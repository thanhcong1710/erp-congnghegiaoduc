<?php

namespace App\Services\Homework\Ai;

/**
 * Prompt chấm Writing (v3).
 * - Hướng dẫn viết bằng tiếng Anh (ít token hơn tiếng Việt), nhận xét cho học viên vẫn bằng tiếng Việt.
 * - Định dạng trả về do responseSchema ép (gradeSchema), không cần mẫu JSON trong prompt.
 * - Phần CỐ ĐỊNH (rubric + checklist + định dạng trả về) luôn đứng đầu → Gemini tự cache, giảm giá token vào.
 * - Checklist rút ra từ 572 comment thật của giáo viên trung tâm.
 * - Email/essay được đánh số từng câu [S1].. để AI soát kỹ từng câu.
 * - JSON trả về dùng key ngắn để giảm token đầu ra, sau đó đổi về cấu trúc lưu DB như cũ.
 */
class WritingPrompt
{
    const STATIC_PROMPT = <<<TXT
You are an experienced TOEIC Writing examiner marking homework of Vietnamese learners, commenting like a teacher on Google Docs.
Score EACH item on the ETS raw scale, strictly and consistently.

SCALES
picture (1 sentence, 2 keywords) 0-3: 3 = no grammar error, both keywords (form changes OK), matches picture; 2 = grammar error not changing meaning; 1 = meaning error OR missing keyword OR not matching picture; 0 = blank/irrelevant.
email (answer the Directions) 0-4: 4 = ALL tasks done, varied sentences, apt vocabulary, clear organisation, almost no errors; 3 = all tasks but unclear spots or repeated minor errors; 2 = one task missing, weak organisation or errors hurting clarity; 1 = 2+ tasks missing or very unclear; 0 = blank/off-topic.
essay (TOEIC Q8, ~300 words) 0-5: 5 ONLY if clear opinion, every point explained with on-topic examples, coherent, varied structures, almost no errors; 4 = good but some errors or a point lacking explanation/relevant example; 3 = opinion but limited development, errors hurt clarity; 2 = little development, many errors; 1 = disjointed; 0 = blank/off-topic.
Task to be written IN VIETNAMESE: s = null, comment only on structure and idea development.

CHECK EVERY SENTENCE [Sn] for:
1 grammar: tense, articles, singular/plural, verb forms, fragments ("Because/While/Although..." alone), random capitals, missing comma after introductory phrases/linkers.
2 vocab: wrong collocations (take on tasks, allow sb to do), word-by-word translation from Vietnamese, fancy words misused, prepositions (in/into).
3 coherence: missing linker between related sentences (contrast -> However; result -> Therefore), short sentences that should be joined, new topic not linked to the previous sentence, info introduced abruptly ("the bus" never mentioned).
4 paragraphs: each body paragraph opens with a topic sentence; intro states the opinion; conclusion short.
5 content: explain WHY instead of stating the obvious; specific examples matching the prompt context (office topic -> office example); no absolutes ("the best", "everyone"); redundant sentences.
6 style: split sentences over ~35 words; academic tone in essays; emails formal, right role, correct recipient name/greeting, thanks at the end, signature.
7 email: verify EVERY requested element is present (e.g. 2 questions + 1 piece of information).
8 picture: both keywords in a correct form, content matches the picture, no invented details; as/although/because/after used correctly.

RULES
- keyword_hint is a code match (found/maybe/missing); verify it yourself. picture_description replaces the image; with neither, chk.pic = null and grade grammar + keywords only.
- err: picture max 2, email max 8, essay max 12, most important first; none -> []. n = sentence number (null for picture), t = grammar|vocab|coherence|content|style|punct, o = exact short quote, f = correction, x = Vietnamese explanation, max 15 words.
- sug only when s < max (picture: a better sentence; email/essay: rewrite the weakest paragraph), otherwise "".
- cmt: max 2 friendly, specific sentences IN VIETNAMESE, always call the student "em".
- chk: kw = both keywords used, kf = keyword forms correct, pic = matches picture, task = all tasks done (null if not applicable). conf = 0-1 confidence in the score.
- Return one answer per id.
TXT;

    const UPGRADE_PROMPT = "Bạn là giáo viên TOEIC Writing. Với mỗi bài làm dưới đây, hãy VIẾT LẠI chính bài của học viên lên mức điểm cao hơn 1 bậc "
        . "(giữ nguyên ý và bố cục của học viên, nâng cấp từ vựng, cấu trúc câu, liên kết; đáp ứng đủ yêu cầu của đề). "
        . "Không viết quá dài so với bài gốc (tối đa +40% số từ). Kèm 3–5 gạch đầu dòng tiếng Việt giải thích điểm đã nâng cấp.\n"
        . 'Trả về JSON: {"answers":[{"question_id":int,"upgraded":"bài viết lại","improvements_vi":["điểm nâng cấp 1","..."]}]}';

    /**
     * Schema trả về khi chấm (structured output của Gemini, dạng OpenAPI)
     */
    public static function gradeSchema(): array
    {
        $bool = ['type' => 'BOOLEAN', 'nullable' => true];
        $error = ['type' => 'OBJECT', 'required' => ['t', 'o', 'f', 'x'], 'properties' => [
            'n' => ['type' => 'INTEGER', 'nullable' => true],
            't' => ['type' => 'STRING', 'enum' => ['grammar', 'vocab', 'coherence', 'content', 'style', 'punct']],
            'o' => ['type' => 'STRING'], 'f' => ['type' => 'STRING'], 'x' => ['type' => 'STRING'],
        ]];
        $answer = ['type' => 'OBJECT', 'required' => ['id', 's', 'chk', 'err', 'sug', 'cmt', 'conf'], 'properties' => [
            'id' => ['type' => 'INTEGER'],
            's' => ['type' => 'INTEGER', 'nullable' => true],
            'chk' => ['type' => 'OBJECT', 'properties' => ['kw' => $bool, 'kf' => $bool, 'pic' => $bool, 'task' => $bool]],
            'err' => ['type' => 'ARRAY', 'items' => $error],
            'sug' => ['type' => 'STRING'], 'cmt' => ['type' => 'STRING'], 'conf' => ['type' => 'NUMBER'],
        ]];
        return ['type' => 'OBJECT', 'required' => ['answers'], 'properties' => ['answers' => ['type' => 'ARRAY', 'items' => $answer]]];
    }

    /**
     * Lấy danh sách câu trả lời dù model trả {"answers":[...]} hay mảng trần [...]
     */
    public static function answersOf(array $data): array
    {
        if (isset($data['answers']) && is_array($data['answers'])) {
            return $data['answers'];
        }
        return array_keys($data) === range(0, count($data) - 1) ? $data : [];
    }

    /**
     * Đánh số câu: "[S1] ... [S2] ..." – giữ xuống dòng giữa các đoạn
     */
    public static function numberSentences(string $text): string
    {
        $n = 0;
        $paragraphs = preg_split('/\R+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $out = [];
        foreach ($paragraphs as $p) {
            $out[] = implode(' ', array_map(function ($s) use (&$n) {
                return '[S' . (++$n) . '] ' . $s;
            }, self::splitSentences(trim($p))));
        }
        return implode("\n", $out);
    }

    /**
     * Tách câu theo . ! ? nhưng không tách sau từ viết tắt (Mr. / Dr. / a.m. / e.g. ...)
     */
    private static function splitSentences(string $paragraph): array
    {
        $pieces = preg_split('/(?<=[.!?])\s+(?=[\p{Lu}"“(\d])/u', $paragraph, -1, PREG_SPLIT_NO_EMPTY);
        $sentences = [];
        foreach ($pieces as $piece) {
            $last = end($sentences);
            if ($last !== false && preg_match('/\b(Mr|Mrs|Ms|Dr|Prof|St|Jr|Sr|Co|Inc|Ltd|No|vs|etc|e\.g|i\.e|a\.m|p\.m)\.$/i', $last)) {
                $sentences[count($sentences) - 1] = $last . ' ' . $piece;
                continue;
            }
            $sentences[] = $piece;
        }
        return $sentences;
    }

    /**
     * Đổi kết quả key ngắn về cấu trúc lưu DB (giữ tương thích giao diện cũ)
     */
    public static function expandResult(array $r): array
    {
        $chk = $r['chk'] ?? [];
        return [
            'question_id' => (int) ($r['id'] ?? 0),
            'score' => $r['s'] ?? null,
            'checks' => [
                'keywords_used' => $chk['kw'] ?? null,
                'keyword_form_ok' => $chk['kf'] ?? null,
                'matches_picture' => $chk['pic'] ?? null,
                'task_completed' => $chk['task'] ?? null,
            ],
            'errors' => array_map(function ($e) {
                return [
                    'sentence' => isset($e['n']) && is_numeric($e['n']) ? (int) $e['n'] : null,
                    'type' => $e['t'] ?? null,
                    'original' => $e['o'] ?? '',
                    'fix' => $e['f'] ?? '',
                    'explain_vi' => $e['x'] ?? '',
                ];
            }, is_array($r['err'] ?? null) ? $r['err'] : []),
            'suggestion' => $r['sug'] ?? '',
            'comment_vi' => $r['cmt'] ?? '',
            'confidence' => isset($r['conf']) ? (float) $r['conf'] : null,
        ];
    }
}

<?php

namespace App\Services\Homework\Ai;

/**
 * Prompt chấm Writing (v2).
 * - Phần CỐ ĐỊNH (rubric + checklist + định dạng trả về) luôn đứng đầu → Gemini tự cache, giảm giá token vào.
 * - Checklist rút ra từ 572 comment thật của giáo viên trung tâm.
 * - Email/essay được đánh số từng câu [S1].. để AI soát kỹ từng câu.
 * - JSON trả về dùng key ngắn để giảm token đầu ra, sau đó đổi về cấu trúc lưu DB như cũ.
 */
class WritingPrompt
{
    const STATIC_PROMPT = <<<TXT
Bạn là giáo viên chấm TOEIC Writing giàu kinh nghiệm, chữa bài tập về nhà cho học viên Việt Nam như khi comment trên Google Docs.
Chấm theo thang điểm thô ETS cho TỪNG câu, nghiêm khắc và nhất quán (cùng bài phải ra cùng điểm).

THANG ĐIỂM:
- picture (1 câu tả tranh với 2 từ khoá), 0–3:
  3 = không lỗi ngữ pháp, đủ 2 từ khoá (được đổi dạng hợp lý), đúng nội dung tranh.
  2 = có lỗi ngữ pháp không làm sai nghĩa; đủ từ khoá; đúng tranh.
  1 = lỗi làm sai/khó hiểu nghĩa, HOẶC thiếu từ khoá, HOẶC không khớp tranh.   0 = trống/không liên quan.
- email (trả lời theo Directions), 0–4:
  4 = đủ MỌI yêu cầu Directions, câu đa dạng, từ vựng phù hợp, bố cục rõ, gần như không lỗi.
  3 = đủ yêu cầu nhưng có chỗ chưa rõ hoặc lỗi nhỏ lặp lại.   2 = thiếu 1 yêu cầu, tổ chức yếu, hoặc lỗi gây khó hiểu.
  1 = thiếu ≥ 2 yêu cầu hoặc rất khó hiểu.   0 = trống/lạc đề.
- essay (TOEIC Q8, ~300 từ), 0–5:
  5 = CHỈ KHI quan điểm rõ, mỗi luận điểm được giải thích + ví dụ sát đề, mạch lạc, đa dạng cấu trúc, gần như không lỗi.
  4 = khá tốt nhưng còn vài lỗi hoặc có luận điểm thiếu giải thích/ví dụ chưa sát.
  3 = có quan điểm nhưng phát triển hạn chế, lỗi ảnh hưởng độ rõ ràng.   2 = rất ít ý, tổ chức yếu, nhiều lỗi.   1 = rời rạc.   0 = trống/lạc đề.
- Đề yêu cầu viết BẰNG TIẾNG VIỆT: s = null, chỉ nhận xét bố cục và cách triển khai ý.

CHECKLIST SOÁT LỖI (đọc TỪNG câu [Sn], ghi mọi vấn đề đáng sửa):
1. Ngữ pháp: thì, mạo từ a/an/the, số ít/nhiều, chia động từ, câu cụt (mệnh đề "Because…/While…/Although…" đứng một mình), viết hoa tuỳ tiện, thiếu dấu phẩy sau trạng ngữ/từ nối.
2. Từ vựng: collocation sai (take on tasks, allow sb to do…), dịch word-by-word, từ "cao" dùng sai ngữ cảnh, sai giới từ (in/into…).
3. Liên kết: thiếu từ nối giữa 2 câu có quan hệ (tương phản → However/In contrast; kết quả → Therefore), 2 câu ngắn nên nối, câu sau không nối tiếp chủ đề câu trước, thông tin xuất hiện đột ngột (dùng "the bus" khi chưa nhắc tới).
4. Cấu trúc đoạn: mỗi đoạn thân bài phải mở bằng topic sentence nêu luận điểm; mở bài nêu rõ quan điểm; kết bài ngắn gọn, không lan man.
5. Nội dung: luận điểm phải giải thích "tại sao", không khẳng định điều hiển nhiên; ví dụ cụ thể và SÁT bối cảnh đề (đề về công ty → ví dụ ở công ty); không tuyệt đối hoá ("the best", "everyone"); câu thừa/lặp ý.
6. Văn phong: câu quá dài (> ~35 từ) nên tách; essay học thuật (tránh khẩu ngữ, "I think" lặp); email trang trọng, đúng vai người viết, đúng tên/xưng hô người nhận, câu cảm ơn ở cuối thư, có ký tên.
7. Email: đếm ĐỦ số ý Directions yêu cầu (vd 2 câu hỏi + 1 thông tin) và trả lời đúng vai.
8. Picture: đủ 2 từ khoá đúng dạng, đúng nội dung tranh, không bịa chi tiết; liên từ (as/although/because/after) dùng đúng nghĩa.

QUY TẮC:
- "keyword_hint" là kết quả code so khớp từ khoá (found/maybe/missing) – chỉ tham khảo, bạn tự xác nhận.
- "picture_description" (nếu có) là mô tả tranh đã được giáo viên duyệt – dùng thay cho ảnh. Không có ảnh lẫn mô tả: chk.pic = null, chỉ chấm ngữ pháp + từ khoá.
- Số lỗi: picture tối đa 2; email tối đa 8; essay tối đa 12 – ưu tiên lỗi quan trọng. Câu không có lỗi: err = [].
- Mỗi lỗi: n = số câu [Sn] (null với picture), t = loại (grammar|vocab|coherence|content|style|punct), o = trích ĐÚNG đoạn gốc (ngắn), f = bản sửa, x = giải thích tiếng Việt ≤ 15 từ.
- sug: chỉ khi s < điểm tối đa – picture: 1 câu đúng hơn; email/essay: viết lại 1 đoạn cần sửa nhất. Đạt tối đa → sug = "".
- cmt: tối đa 2 câu tiếng Việt, giọng giáo viên thân thiện, cụ thể, LUÔN xưng "em" với học viên.
- conf: 0–1, mức chắc chắn về điểm.

ĐỊNH DẠNG TRẢ VỀ (JSON, đủ mọi id):
{"answers":[{"id":int,"s":int|null,"chk":{"kw":bool|null,"kf":bool|null,"pic":bool|null,"task":bool|null},"err":[{"n":int|null,"t":"","o":"","f":"","x":""}],"sug":"","cmt":"","conf":0.0}]}
(kw = dùng đủ từ khoá, kf = đúng dạng từ khoá, pic = đúng tranh, task = đủ yêu cầu đề; không áp dụng → null)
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

<?php

namespace App\Services\Homework;

use App\Providers\UtilityServiceProvider as u;
use App\Services\Homework\Ai\GeminiClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Chuyển đề Writing từ Google Docs (link "ai có link đều xem được") thành danh sách mục làm bài trên web:
 * section (tiêu đề/hướng dẫn), picture (tranh + từ khoá), email, essay, text.
 * AI (Gemini) dựng cấu trúc, ảnh được tải về public/static/upload/homework/.
 */
class WritingDocConverter
{
    const TYPES = ['section', 'picture', 'email', 'essay', 'text'];

    private $gemini;

    // Dùng client riêng của Homework (gọi thẳng Google, không qua proxy chatbot)
    public function __construct(GeminiClient $gemini)
    {
        $this->gemini = $gemini;
    }

    /**
     * Chuyển 1 buổi: trả về ['items' => [...], 'images' => [...src], 'usage' => [...]]
     */
    public function convert(string $materialUrl): array
    {
        $doc = $this->fetchBlocks($materialUrl);
        $prompt = $this->buildPrompt($doc['lines']);
        // GeminiClient tự thử lại tối đa 3 lần khi JSON hỏng / lỗi tạm thời
        $result = $this->gemini->generateJson([['text' => $prompt]], [
            'temperature' => 0.1,
            'max_tokens' => 32768,
            'timeout' => 240,
        ]);
        $usage = $result['usage'];
        $usage['total_tokens'] = $usage['input_tokens'] + $usage['audio_tokens'] + $usage['output_tokens'];
        $items = $this->normalize($result['data']['items'] ?? [], count($doc['images']));
        return ['items' => $items, 'images' => $doc['images'], 'usage' => $usage];
    }

    /**
     * Tải HTML bản mobilebasic và tách thành các dòng theo thứ tự (ảnh đánh dấu [IMG k])
     */
    public function fetchBlocks(string $materialUrl): array
    {
        if (!preg_match('#/document/d/([A-Za-z0-9_-]+)#', $materialUrl, $m)) {
            throw new \Exception('Link đề bài không phải Google Docs: ' . $materialUrl);
        }
        $res = Http::timeout(60)->get("https://docs.google.com/document/d/{$m[1]}/mobilebasic");
        if (!$res->successful()) {
            throw new \Exception('Không tải được đề (cần bật chia sẻ "Bất kỳ ai có đường liên kết"): HTTP ' . $res->status());
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>' . $res->body());
        libxml_clear_errors();
        $root = (new \DOMXPath($dom))->query("//*[contains(@class,'doc-content')]")->item(0) ?: $dom->getElementsByTagName('body')->item(0);

        $state = (object) ['lines' => [], 'images' => [], 'buf' => ''];
        $this->walk($root, $state);
        $this->flush($state);
        return ['lines' => $state->lines, 'images' => $state->images];
    }

    private function walk(\DOMNode $node, $state): void
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMText) {
                $state->buf .= $child->nodeValue;
                continue;
            }
            if (!$child instanceof \DOMElement || in_array($child->nodeName, ['script', 'style'])) {
                continue;
            }
            $tag = $child->nodeName;
            if ($tag === 'img') {
                $this->flush($state);
                $state->images[] = $child->getAttribute('src');
                $state->lines[] = '[IMG ' . (count($state->images) - 1) . ']';
                continue;
            }
            if ($tag === 'table') {
                $this->flush($state);
                $state->lines[] = '[BẢNG]';
            }
            if ($tag === 'tr') {
                $this->flush($state);
                $state->lines[] = '[HÀNG]';
            }
            if ($tag === 'br') {
                $this->flush($state);
            }
            $this->walk($child, $state);
            if (in_array($tag, ['p', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'td', 'div'])) {
                $this->flush($state);
            }
            if ($tag === 'table') {
                $state->lines[] = '[/BẢNG]';
            }
        }
    }

    private function flush($state): void
    {
        $text = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $state->buf));
        if ($text !== '') {
            $state->lines[] = $text;
        }
        $state->buf = '';
    }

    private function buildPrompt(array $lines): string
    {
        $doc = implode("\n", $lines);
        return <<<PROMPT
Bạn là trợ lý số hoá đề bài tập TOEIC Writing. Dưới đây là nội dung 1 file đề (dạng dòng, giữ nguyên thứ tự).
Ký hiệu: [IMG k] = ảnh thứ k (k bắt đầu từ 0); [BẢNG]...[/BẢNG] = bảng; [HÀNG] = bắt đầu 1 hàng của bảng.

Hãy chuyển thành danh sách "items" theo đúng thứ tự xuất hiện để học viên xem và làm bài trực tiếp trên web.
Mỗi item là 1 object:
- "type": một trong
  * "section": tiêu đề phần / hướng dẫn chung, KHÔNG cần trả lời (VD: "BÀI 1", "Questions 1-5: ...", "Directions: ...", bảng tiêu chí chấm, bài mẫu để tham khảo)
  * "picture": viết câu theo tranh (TOEIC Q1-5). Mỗi cặp (ảnh, từ khoá) là 1 item riêng. Nếu 1 ảnh có nhiều dòng từ khoá thì tạo nhiều item dùng chung image_index. Nếu không thấy từ khoá dạng chữ (từ khoá nằm trong ảnh) thì để keywords rỗng.
  * "email": trả lời email (TOEIC Q6-7). prompt = TOÀN BỘ email (From/To/Subject/Sent + nội dung) giữ xuống dòng, rồi dòng Directions.
  * "essay": viết bài luận / đoạn văn / mở bài (TOEIC Q8 hoặc yêu cầu viết đoạn). prompt = đề bài + directions liên quan.
  * "text": câu hỏi cần trả lời khác.
- "title": nhãn ngắn hiển thị (VD: "Bài 1 · Tranh 1", "Email 1", "Question 8", "Đề 2"). Với section là tiêu đề phần.
- "prompt": nội dung đề/hướng dẫn, GIỮ NGUYÊN văn bản gốc (không dịch, không tóm tắt), dùng \\n để xuống dòng. Với picture có thể để rỗng.
- "keywords": từ khoá của câu tranh, dạng "a / b" (chỉ với picture), ngược lại "".
- "image_index": số k của ảnh liên quan (picture bắt buộc nếu có ảnh; section/essay có ảnh minh hoạ thì điền), không có thì null.
- "answer_hint": gợi ý ngắn cách làm bằng tiếng Việt nếu đề yêu cầu (VD: "Viết 1 câu", "Viết bằng tiếng Việt", "Viết mở bài"), không có thì "".
- "max_score": picture=3, email=4, essay=5, text=3, section=0.

Quy tắc:
- Bỏ qua các dòng chỉ là chỗ trống để điền ("Đáp án: _____", "Answer:", ô trống) và tiêu đề cột bảng như "Đề bài | Đáp án".
- Phần "BÀI MẪU"/sample answer: gộp vào 1 item "section" có title "Bài mẫu tham khảo".
- Không bịa nội dung, không bỏ sót câu hỏi nào.

Chỉ trả về JSON dạng: {"items": [ ... ]}

===== NỘI DUNG ĐỀ =====
{$doc}
PROMPT;
    }

    /**
     * Chuẩn hoá & kiểm tra kết quả AI
     */
    private function normalize(array $items, int $imageCount): array
    {
        $out = [];
        foreach ($items as $it) {
            $type = in_array($it['type'] ?? '', self::TYPES, true) ? $it['type'] : 'text';
            $img = isset($it['image_index']) && is_numeric($it['image_index']) ? (int) $it['image_index'] : null;
            $out[] = [
                'type' => $type,
                'title' => mb_substr(trim((string) ($it['title'] ?? '')), 0, 200),
                'prompt' => trim((string) ($it['prompt'] ?? '')),
                'keywords' => mb_substr(trim((string) ($it['keywords'] ?? '')), 0, 250),
                'image_index' => ($img !== null && $img >= 0 && $img < $imageCount) ? $img : null,
                'answer_hint' => mb_substr(trim((string) ($it['answer_hint'] ?? '')), 0, 200),
                'max_score' => $type === 'section' ? 0 : (int) ($it['max_score'] ?? 3),
            ];
        }
        // Tiêu đề phần không giữ ảnh nếu câu ngay sau đã dùng ảnh đó (tránh hiện ảnh 2 lần)
        foreach ($out as $i => $it) {
            if ($it['type'] === 'section' && $it['image_index'] !== null
                && isset($out[$i + 1]) && $out[$i + 1]['image_index'] === $it['image_index']) {
                $out[$i]['image_index'] = null;
            }
        }
        return $out;
    }

    /**
     * Tải ảnh được dùng về public/static/upload/homework/lesson_{id}/ và trả map index => đường dẫn
     */
    public function storeImages(int $lessonId, array $items, array $images): array
    {
        $used = array_unique(array_filter(array_column($items, 'image_index'), 'is_int'));
        $dir = "static/upload/homework/lesson_{$lessonId}";
        if (!is_dir(public_path($dir))) {
            mkdir(public_path($dir), 0755, true);
        }
        $map = [];
        foreach ($used as $idx) {
            $res = Http::timeout(60)->get($images[$idx]);
            if (!$res->successful()) {
                continue;
            }
            $ext = strpos((string) $res->header('Content-Type'), 'png') !== false ? 'png' : 'jpg';
            $path = "{$dir}/img_{$idx}.{$ext}";
            file_put_contents(public_path($path), $res->body());
            $map[$idx] = $path;
        }
        return $map;
    }

    /**
     * Ghi đè toàn bộ câu hỏi của buổi bằng các item đã chuyển
     */
    public function save(int $lessonId, array $items, array $imageMap): int
    {
        $now = date('Y-m-d H:i:s');
        DB::transaction(function () use ($lessonId, $items, $imageMap, $now) {
            DB::delete('DELETE FROM hw_questions WHERE lesson_id = ?', [$lessonId]);
            $no = 0;
            foreach ($items as $i => $it) {
                $isQuestion = $it['type'] !== 'section';
                u::insertSimpleRow([
                    'lesson_id' => $lessonId,
                    'sort_order' => $i + 1,
                    'question_no' => $isQuestion ? ++$no : null,
                    'question_type' => $it['type'],
                    'prompt_text' => $it['prompt'],
                    'image_key' => $it['image_index'] !== null ? ($imageMap[$it['image_index']] ?? null) : null,
                    'keywords' => $it['keywords'] ?: null,
                    'max_score' => $it['max_score'],
                    'rubric_json' => json_encode(['title' => $it['title'], 'hint' => $it['answer_hint']], JSON_UNESCAPED_UNICODE),
                    'source' => 'ai',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], 'hw_questions');
            }
        });
        return count($items);
    }
}

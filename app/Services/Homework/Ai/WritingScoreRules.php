<?php

namespace App\Services\Homework\Ai;

/**
 * Giới hạn điểm AI bằng luật cứng (AI hay chấm "rộng tay").
 * Ngưỡng cấu hình ở config/homework.php → ai.rules. Trả điểm sau giới hạn + danh sách luật đã áp dụng.
 */
class WritingScoreRules
{
    const LANG_TYPES = ['grammar', 'vocab', 'punct'];
    const IDEA_TYPES = ['coherence', 'content'];

    /**
     * @return array [int|null $score, string[] $applied]
     */
    public function apply(string $type, ?int $score, array $feedback, string $answer): array
    {
        if ($score === null) {
            return [null, []];
        }
        $caps = $this->capsFor($type, $feedback, $answer);
        $applied = [];
        foreach ($caps as $reason => $max) {
            if ($score > $max) {
                $score = $max;
                $applied[] = $reason . ' → tối đa ' . $max;
            }
        }
        return [$score, $applied];
    }

    /**
     * Danh sách [lý do => điểm tối đa] theo dạng bài
     */
    private function capsFor(string $type, array $fb, string $answer): array
    {
        $r = config('homework.ai.rules');
        $lang = $this->countErrors($fb, self::LANG_TYPES);
        $checks = $fb['checks'] ?? [];
        if ($type === 'picture') {
            $caps = [];
            if (($checks['keywords_used'] ?? null) === false) {
                $caps['Thiếu từ khoá'] = $r['picture_keyword_missing_max'];
            }
            if (($checks['matches_picture'] ?? null) === false) {
                $caps['Không đúng nội dung tranh'] = $r['picture_keyword_missing_max'];
            }
            if ($this->countErrors($fb, ['grammar']) > 0) {
                $caps['Có lỗi ngữ pháp'] = $r['picture_grammar_max'];
            }
            return $caps;
        }
        if ($type === 'email') {
            $caps = $this->thresholdCaps($lang, $r['email_lang_errors'], 'lỗi ngữ pháp/từ vựng');
            if (($checks['task_completed'] ?? null) === false) {
                $caps['Thiếu yêu cầu đề bài'] = $r['email_task_missing_max'];
            }
            return $caps;
        }
        if ($type === 'essay') {
            return $this->wordCaps(str_word_count($answer), $r['essay_words'])
                + $this->thresholdCaps($lang, $r['essay_lang_errors'], 'lỗi ngữ pháp/từ vựng')
                + $this->thresholdCaps($this->countErrors($fb, self::IDEA_TYPES), $r['essay_idea_errors'], 'lỗi mạch ý/nội dung');
        }
        return [];
    }

    private function countErrors(array $fb, array $types): int
    {
        return count(array_filter($fb['errors'] ?? [], function ($e) use ($types) {
            return in_array($e['type'] ?? '', $types, true);
        }));
    }

    /**
     * Ngưỡng dạng [số lỗi tối thiểu => điểm tối đa] – lấy mức nặng nhất đạt tới
     */
    private function thresholdCaps(int $count, array $thresholds, string $label): array
    {
        krsort($thresholds);
        foreach ($thresholds as $min => $max) {
            if ($count >= $min) {
                return ["$count $label" => $max];
            }
        }
        return [];
    }

    /**
     * Ngưỡng số từ [dưới N từ => điểm tối đa] – lấy mức nặng nhất
     */
    private function wordCaps(int $words, array $thresholds): array
    {
        ksort($thresholds);
        foreach ($thresholds as $below => $max) {
            if ($words < $below) {
                return ["Bài chỉ $words từ" => $max];
            }
        }
        return [];
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Video buổi học (lesson_report_images.media_type = 'video').
 * - Server có ffmpeg → nén H.264/AAC, cạnh dài ≤ VIDEO_MAX_SIDE, faststart (xem được khi đang tải) + tạo ảnh bìa.
 * - Không có ffmpeg → giữ nguyên file gốc.
 * Chạy nền: php artisan lessonReports:processVideo {id}
 */
class LessonReportMedia
{
    const VIDEO_MAX_SIDE = 1280;
    const VIDEO_CRF = 28;
    const VIDEO_AUDIO_BITRATE = '96k';

    private static $bin = [];

    public static function videoReady()
    {
        return Schema::hasTable('lesson_report_images') && Schema::hasColumn('lesson_report_images', 'media_type');
    }

    /** Đường dẫn ffmpeg/ffprobe, null nếu server không có */
    public static function bin($name)
    {
        if (!array_key_exists($name, self::$bin)) {
            $path = null;
            if (function_exists('shell_exec')) {
                $out = trim((string)@shell_exec('command -v ' . escapeshellarg($name) . ' 2>/dev/null'));
                if ($out !== '' && is_executable($out)) $path = $out;
            }
            // PHP-FPM thường không có PATH → thử các vị trí phổ biến
            foreach (['/usr/bin/', '/usr/local/bin/', '/bin/', '/opt/homebrew/bin/'] as $d) {
                if (!$path && @is_executable($d . $name)) $path = $d . $name;
            }
            self::$bin[$name] = $path;
        }
        return self::$bin[$name];
    }

    public static function canTranscode()
    {
        return self::bin('ffmpeg') && self::bin('ffprobe');
    }

    /** Thông tin video: [width, height, duration] hoặc null nếu không phải video hợp lệ */
    public static function probe($file)
    {
        $ffprobe = self::bin('ffprobe');
        if (!$ffprobe) return null;
        $cmd = $ffprobe . ' -v error -select_streams v:0 -show_entries stream=width,height:format=duration -of json ' . escapeshellarg($file) . ' 2>/dev/null';
        $json = json_decode((string)@shell_exec($cmd), true);
        $st = $json['streams'][0] ?? null;
        if (!$st || empty($st['width'])) return null;
        return [(int)$st['width'], (int)$st['height'], isset($json['format']['duration']) ? (int)round($json['format']['duration']) : null];
    }

    /** Chạy nén video ở tiến trình nền (không chặn request upload) */
    public static function dispatch($id)
    {
        $php = PHP_BINDIR . '/php';
        if (!is_executable($php)) $php = 'php';
        $nohup = @is_executable('/usr/bin/nohup') ? '/usr/bin/nohup ' : (@is_executable('/bin/nohup') ? '/bin/nohup ' : '');
        $cmd = 'cd ' . escapeshellarg(base_path()) . ' && ' . $nohup . escapeshellarg($php) . ' artisan lessonReports:processVideo ' . (int)$id . ' > /dev/null 2>&1 &';
        @exec($cmd);
    }

    /** Nén video + tạo ảnh bìa, cập nhật bản ghi. Trả về thông báo kết quả. */
    public static function processVideo($id)
    {
        $row = DB::selectOne("SELECT * FROM lesson_report_images WHERE id = ? AND media_type = 'video'", [(int)$id]);
        if (!$row) return 'Không tìm thấy video';
        $src = public_path(ltrim($row->path, '/'));
        if (!is_file($src)) {
            DB::update("UPDATE lesson_report_images SET processing = 0 WHERE id = ?", [(int)$id]);
            return 'Không thấy file gốc';
        }
        if (!self::canTranscode()) {
            DB::update("UPDATE lesson_report_images SET processing = 0 WHERE id = ?", [(int)$id]);
            return 'Server không có ffmpeg – giữ nguyên file gốc';
        }
        @set_time_limit(0);
        $dir = dirname($src);
        $base = preg_replace('/(_src)?\.[^.]+$/', '', basename($src));
        $out = $dir . '/' . $base . '.mp4';
        $tmp = $dir . '/' . $base . '_tmp.mp4';
        $poster = $dir . '/' . $base . '_poster.jpg';
        $max = self::VIDEO_MAX_SIDE;
        // Thu cạnh dài về ≤ $max, giữ tỉ lệ, kích thước chẵn (yêu cầu của H.264)
        $scale = "scale='if(gt(iw,ih),min($max,iw),-2)':'if(gt(iw,ih),-2,min($max,ih))'";
        $cmd = self::bin('ffmpeg') . ' -y -v error -i ' . escapeshellarg($src)
            . ' -vf ' . escapeshellarg($scale) . ' -c:v libx264 -preset veryfast -crf ' . self::VIDEO_CRF . ' -pix_fmt yuv420p'
            . ' -c:a aac -b:a ' . self::VIDEO_AUDIO_BITRATE . ' -ac 2 -movflags +faststart ' . escapeshellarg($tmp) . ' 2>&1';
        $log = (string)@shell_exec($cmd);
        $ok = is_file($tmp) && filesize($tmp) > 0 && self::probe($tmp);

        $final = $src;
        if ($ok) {
            // Bản nén lớn hơn bản gốc mp4 → giữ bản gốc
            $srcIsMp4 = preg_match('/\.mp4$/i', $src);
            if ($srcIsMp4 && filesize($tmp) >= filesize($src)) {
                @unlink($tmp);
            } else {
                if (is_file($out) && $out !== $src) @unlink($out);
                rename($tmp, $out);
                if ($out !== $src) @unlink($src);
                $final = $out;
            }
        } else {
            @unlink($tmp);
            Log::warning('lessonReports:processVideo ffmpeg lỗi #' . $id . ': ' . mb_substr($log, 0, 500));
        }

        // Ảnh bìa: khung hình ở giây thứ 1 (video quá ngắn thì khung đầu)
        $posterOk = false;
        foreach (['1', '0'] as $ss) {
            @shell_exec(self::bin('ffmpeg') . ' -y -v error -ss ' . $ss . ' -i ' . escapeshellarg($final)
                . ' -frames:v 1 -vf ' . escapeshellarg("scale='if(gt(iw,ih),min(640,iw),-2)':'if(gt(iw,ih),-2,min(640,ih))'") . ' -q:v 5 ' . escapeshellarg($poster) . ' 2>/dev/null');
            if (is_file($poster) && filesize($poster) > 0) { $posterOk = true; break; }
        }

        $info = self::probe($final);
        $rel = '/' . ltrim(str_replace(public_path(), '', $final), '/');
        $posterRel = $posterOk ? '/' . ltrim(str_replace(public_path(), '', $poster), '/') : ($row->poster ?? null);
        DB::update("UPDATE lesson_report_images SET path = ?, poster = ?, width = ?, height = ?, duration = ?, size = ?, processing = 0, updated_at = ? WHERE id = ?", [
            $rel,
            $posterRel,
            $info ? $info[0] : $row->width, $info ? $info[1] : $row->height, $info ? $info[2] : $row->duration,
            filesize($final), date('Y-m-d H:i:s'), (int)$id,
        ]);
        // Bị xoá trong lúc đang nén → dọn file
        $now = DB::selectOne("SELECT status FROM lesson_report_images WHERE id = ?", [(int)$id]);
        if ($now && (int)$now->status === 0) self::deleteFiles((object)['path' => $rel, 'poster' => $posterRel]);
        return $ok ? 'Đã nén video' : 'Nén lỗi – giữ file gốc';
    }

    /** Xoá file của 1 bản ghi (chỉ trong thư mục ảnh buổi học) */
    public static function deleteFiles($row)
    {
        foreach ([$row->path ?? null, $row->poster ?? null] as $p) {
            if ($p && strpos($p, '/static/upload/lesson-reports/') === 0 && strpos($p, '..') === false) {
                @unlink(public_path(ltrim($p, '/')));
            }
        }
    }
}

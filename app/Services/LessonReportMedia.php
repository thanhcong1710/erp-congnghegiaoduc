<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Video buổi học (lesson_report_images.media_type = 'video').
 * - Mặc định KHÔNG nén video (giữ nguyên file gốc); ảnh bìa do trình duyệt tạo, thiếu thì server cắt 1 khung bằng ffmpeg.
 * - Nén thủ công khi cần (H.264 ≤ VIDEO_MAX_SIDE, faststart): php artisan lessonReports:processVideo {id}
 */
class LessonReportMedia
{
    const VIDEO_MAX_SIDE = 1280;
    const VIDEO_CRF = 28;
    const VIDEO_AUDIO_BITRATE = '96k';
    /** superfast: nhanh hơn veryfast ~1.5–2 lần, file lớn hơn chút (bù bằng CRF) */
    const VIDEO_PRESET = 'superfast';
    /** Video H.264 có bitrate ≤ mức này thì giữ nguyên luồng hình (không nén lại) */
    const COPY_MAX_BITRATE = 4000000;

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

    /** Thông tin chi tiết để chọn cách xử lý: codec, fps, bitrate, codec âm thanh */
    public static function probeDetail($file)
    {
        $ffprobe = self::bin('ffprobe');
        if (!$ffprobe) return null;
        $cmd = $ffprobe . ' -v error -show_entries stream=codec_type,codec_name,width,height,avg_frame_rate,pix_fmt:format=duration,bit_rate,format_name -of json ' . escapeshellarg($file) . ' 2>/dev/null';
        $json = json_decode((string)@shell_exec($cmd), true);
        if (!$json) return null;
        $v = null; $a = null;
        foreach ($json['streams'] ?? [] as $st) {
            if (($st['codec_type'] ?? '') === 'video' && !$v) $v = $st;
            if (($st['codec_type'] ?? '') === 'audio' && !$a) $a = $st;
        }
        if (!$v) return null;
        $fps = 0;
        if (!empty($v['avg_frame_rate']) && strpos($v['avg_frame_rate'], '/') !== false) {
            list($n, $d) = explode('/', $v['avg_frame_rate']);
            $fps = (int)$d ? $n / $d : 0;
        }
        return [
            'vcodec' => $v['codec_name'] ?? '', 'pix_fmt' => $v['pix_fmt'] ?? '', 'width' => (int)($v['width'] ?? 0), 'height' => (int)($v['height'] ?? 0),
            'fps' => $fps, 'acodec' => $a['codec_name'] ?? null, 'bitrate' => (int)($json['format']['bit_rate'] ?? 0),
            'duration' => (float)($json['format']['duration'] ?? 0),
        ];
    }

    /**
     * Tạo ảnh bìa từ 1 khung hình (giây 1, video quá ngắn thì khung đầu), ≤ 640px. Chỉ cắt 1 khung → nhanh.
     * Dùng khi trình duyệt không tự tạo được ảnh bìa (vd video HEVC trên Chrome).
     */
    public static function makePoster($video, $poster)
    {
        $ff = self::bin('ffmpeg');
        if (!$ff) return false;
        foreach (['1', '0'] as $ss) {
            @shell_exec($ff . ' -y -v error -ss ' . $ss . ' -i ' . escapeshellarg($video)
                . ' -frames:v 1 -vf ' . escapeshellarg("scale='if(gt(iw,ih),min(640,iw),-2)':'if(gt(iw,ih),-2,min(640,ih))'") . ' -q:v 5 ' . escapeshellarg($poster) . ' 2>/dev/null');
            if (is_file($poster) && filesize($poster) > 0) return true;
        }
        return false;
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
        $ff = self::bin('ffmpeg');
        $d = self::probeDetail($src);

        // Chỉ 1 video được nén tại 1 thời điểm (server ít CPU) → các video sau xếp hàng
        $lock = @fopen(storage_path('app/lesson_report_video.lock'), 'c');
        if ($lock) flock($lock, LOCK_EX);

        // Video đã chuẩn (H.264 8-bit, ≤ $max px, ≤ 31 fps, bitrate vừa phải, âm thanh AAC/không có)
        // → không mã hoá lại, chỉ đóng gói lại MP4 + faststart: xong trong vài giây
        $copyOk = $d && $d['vcodec'] === 'h264' && $d['pix_fmt'] === 'yuv420p'
            && max($d['width'], $d['height']) <= $max && $d['fps'] <= 31
            && ($d['bitrate'] === 0 || $d['bitrate'] <= self::COPY_MAX_BITRATE)
            && in_array($d['acodec'], [null, 'aac'], true);
        if ($copyOk) {
            $cmd = $ff . ' -y -v error -i ' . escapeshellarg($src) . ' -map 0:v:0 -map 0:a:0? -c copy -movflags +faststart ' . escapeshellarg($tmp) . ' 2>&1';
        } else {
            // Thu cạnh dài về ≤ $max, giữ tỉ lệ, kích thước chẵn (yêu cầu của H.264); > 30fps (iPhone 60fps) → 30fps
            $vf = "scale='if(gt(iw,ih),min($max,iw),-2)':'if(gt(iw,ih),-2,min($max,ih))'";
            if ($d && $d['fps'] > 31) $vf .= ',fps=30';
            $cmd = $ff . ' -y -v error -i ' . escapeshellarg($src) . ' -map 0:v:0 -map 0:a:0?'
                . ' -vf ' . escapeshellarg($vf) . ' -c:v libx264 -preset ' . self::VIDEO_PRESET . ' -crf ' . self::VIDEO_CRF
                . ' -pix_fmt yuv420p -threads 0 -c:a aac -b:a ' . self::VIDEO_AUDIO_BITRATE . ' -ac 2 -movflags +faststart ' . escapeshellarg($tmp) . ' 2>&1';
        }
        $started = microtime(true);
        $log = (string)@shell_exec($cmd);
        if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
        Log::info(sprintf('lessonReports:processVideo #%d %s %.1fs (%s %dx%d %.0ffps %.0fs)', $id, $copyOk ? 'copy' : 'x264', microtime(true) - $started,
            $d['vcodec'] ?? '?', $d['width'] ?? 0, $d['height'] ?? 0, $d['fps'] ?? 0, $d['duration'] ?? 0));
        $ok = is_file($tmp) && filesize($tmp) > 0 && self::probe($tmp);

        $final = $src;
        if ($ok) {
            // Bản nén lớn hơn bản gốc mp4 → giữ bản gốc
            $srcIsMp4 = preg_match('/\.mp4$/i', $src);
            if (!$copyOk && $srcIsMp4 && filesize($tmp) >= filesize($src)) {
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
        $posterOk = self::makePoster($final, $poster);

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

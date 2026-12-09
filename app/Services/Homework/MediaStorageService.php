<?php

namespace App\Services\Homework;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Lưu media bài tập trên Cloudflare R2 (bucket private).
 * Trình duyệt upload/tải trực tiếp qua presigned URL, server không giữ file.
 */
class MediaStorageService
{
    /**
     * Tạo object key cho bài nộp:
     * classes/{class_id}/submissions/{assignment_id}/{student_id}/{uuid}.{ext}
     */
    public function makeSubmissionKey(int $classId, int $assignmentId, int $studentId, string $mime): string
    {
        $ext = $this->extensionFromMime($mime);
        return "classes/{$classId}/submissions/{$assignmentId}/{$studentId}/" . Str::uuid() . ".{$ext}";
    }

    /**
     * Object key cho ảnh đề / tài liệu của buổi học
     */
    public function makeLessonKey(int $lessonId, string $mime): string
    {
        $ext = $this->extensionFromMime($mime);
        return "lessons/{$lessonId}/" . Str::uuid() . ".{$ext}";
    }

    /**
     * Presigned PUT URL (trình duyệt PUT file thẳng lên R2)
     */
    public function presignUpload(string $key, string $mime): string
    {
        $client = $this->client();
        $command = $client->getCommand('PutObject', [
            'Bucket' => $this->bucket(),
            'Key' => $key,
            'ContentType' => $mime,
        ]);
        $ttl = '+' . config('homework.presign_upload_ttl') . ' minutes';
        return (string) $client->createPresignedRequest($command, $ttl)->getUri();
    }

    /**
     * Presigned GET URL để xem/nghe file
     */
    public function presignDownload(string $key): string
    {
        $client = $this->client();
        $command = $client->getCommand('GetObject', [
            'Bucket' => $this->bucket(),
            'Key' => $key,
        ]);
        $ttl = '+' . config('homework.presign_download_ttl') . ' minutes';
        return (string) $client->createPresignedRequest($command, $ttl)->getUri();
    }

    /**
     * Lấy metadata thực tế của object sau khi upload (kiểm tra dung lượng)
     */
    public function head(string $key): ?array
    {
        try {
            $res = $this->client()->headObject(['Bucket' => $this->bucket(), 'Key' => $key]);
            return [
                'size' => (int) $res['ContentLength'],
                'mime' => (string) $res['ContentType'],
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    public function delete(string $key): void
    {
        Storage::disk(config('homework.disk'))->delete($key);
    }

    public function isAllowedMime(string $mime): bool
    {
        return in_array($mime, config('homework.allowed_mimes'), true);
    }

    private function client()
    {
        return Storage::disk(config('homework.disk'))->getDriver()->getAdapter()->getClient();
    }

    private function bucket(): string
    {
        return config('filesystems.disks.' . config('homework.disk') . '.bucket');
    }

    private function extensionFromMime(string $mime): string
    {
        $map = [
            'video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov',
            'audio/mpeg' => 'mp3', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a',
            'audio/webm' => 'webm', 'audio/wav' => 'wav',
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        ];
        return $map[$mime] ?? 'bin';
    }
}

<?php

namespace App\Http\Controllers\Homework;

use App\Http\Controllers\Controller;
use App\Providers\UtilityServiceProvider as u;
use App\Services\Homework\Ai\PictureCaptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Quản lý giáo trình bài tập về nhà: giáo trình → buổi học → câu hỏi
 */
class CurriculumController extends Controller
{
    /**
     * Danh sách giáo trình (kèm số buổi)
     */
    public function list(Request $request)
    {
        $bindings = [];
        $cond = "c.status > 0";
        if (!empty($request->product_id)) {
            $cond .= " AND c.product_id = ?";
            $bindings[] = (int) $request->product_id;
        }
        if (!empty($request->keyword)) {
            $cond .= " AND c.title LIKE ?";
            $bindings[] = '%' . $request->keyword . '%';
        }

        $list = DB::select("SELECT c.*, p.name AS product_name,
                (SELECT COUNT(id) FROM hw_lessons WHERE curriculum_id = c.id AND status > 0) AS total_lessons
            FROM hw_curriculums AS c
            LEFT JOIN products AS p ON p.id = c.product_id
            WHERE $cond ORDER BY c.id DESC", $bindings);

        return response()->json((object) ['status' => 1, 'data' => $list]);
    }

    /**
     * Chi tiết giáo trình + danh sách buổi
     */
    public function show($id)
    {
        $id = (int) $id;
        $curriculum = u::first("SELECT c.*, p.name AS product_name FROM hw_curriculums AS c
            LEFT JOIN products AS p ON p.id = c.product_id WHERE c.id = $id AND c.status > 0");
        if (!$curriculum) {
            return response()->json((object) ['status' => 0, 'message' => 'Giáo trình không tồn tại']);
        }
        $curriculum->lessons = u::query("SELECT l.*,
                (SELECT COUNT(id) FROM hw_questions WHERE lesson_id = l.id) AS total_questions
            FROM hw_lessons AS l WHERE l.curriculum_id = $id AND l.status > 0 ORDER BY l.lesson_no");

        return response()->json((object) ['status' => 1, 'data' => $curriculum]);
    }

    /**
     * Tạo mới / cập nhật giáo trình
     */
    public function save(Request $request)
    {
        if (empty($request->title) || empty($request->product_id) || !in_array($request->skill, ['speaking', 'writing'])) {
            return response()->json((object) ['status' => 0, 'message' => 'Vui lòng nhập đủ tên, sản phẩm và kỹ năng']);
        }
        $now = date('Y-m-d H:i:s');
        $data = [
            'product_id' => (int) $request->product_id,
            'skill' => $request->skill,
            'title' => $request->title,
            'instruction' => $request->instruction,
            'updated_at' => $now,
            'updator_id' => Auth::user()->id,
        ];
        $id = (int) $request->id;
        if ($id > 0) {
            u::updateSimpleRow($data, ['id' => $id], 'hw_curriculums');
        } else {
            $data['created_at'] = $now;
            $data['creator_id'] = Auth::user()->id;
            $id = u::insertSimpleRow($data, 'hw_curriculums');
        }

        return response()->json((object) ['status' => 1, 'message' => 'Lưu giáo trình thành công', 'data' => ['id' => $id]]);
    }

    /**
     * Xóa mềm giáo trình
     */
    public function delete($id)
    {
        u::updateSimpleRow(
            ['status' => 0, 'updated_at' => date('Y-m-d H:i:s'), 'updator_id' => Auth::user()->id],
            ['id' => (int) $id],
            'hw_curriculums'
        );
        return response()->json((object) ['status' => 1, 'message' => 'Xóa giáo trình thành công']);
    }

    /**
     * Tạo mới / cập nhật buổi học
     */
    public function saveLesson(Request $request)
    {
        $curriculumId = (int) $request->curriculum_id;
        $lessonNo = (int) $request->lesson_no;
        if ($curriculumId <= 0 || $lessonNo <= 0) {
            return response()->json((object) ['status' => 0, 'message' => 'Thiếu giáo trình hoặc số buổi']);
        }
        $id = (int) $request->id;
        $duplicate = DB::select(
            "SELECT id FROM hw_lessons WHERE curriculum_id = ? AND lesson_no = ? AND id <> ?",
            [$curriculumId, $lessonNo, $id]
        );
        if ($duplicate) {
            return response()->json((object) ['status' => 0, 'message' => "Buổi $lessonNo đã tồn tại trong giáo trình"]);
        }

        $data = $this->lessonPayload($request);
        if ($id > 0) {
            u::updateSimpleRow($data, ['id' => $id], 'hw_lessons');
        } else {
            $data['created_at'] = $data['updated_at'];
            $data['creator_id'] = Auth::user()->id;
            $id = u::insertSimpleRow($data, 'hw_lessons');
        }

        return response()->json((object) ['status' => 1, 'message' => 'Lưu buổi học thành công', 'data' => ['id' => $id]]);
    }

    /**
     * Xóa mềm buổi học
     */
    public function deleteLesson($id)
    {
        u::updateSimpleRow(
            ['status' => 0, 'updated_at' => date('Y-m-d H:i:s'), 'updator_id' => Auth::user()->id],
            ['id' => (int) $id],
            'hw_lessons'
        );
        return response()->json((object) ['status' => 1, 'message' => 'Xóa buổi học thành công']);
    }

    /**
     * Danh sách câu hỏi của buổi
     */
    public function listQuestions($lessonId)
    {
        $lessonId = (int) $lessonId;
        $lesson = u::first("SELECT * FROM hw_lessons WHERE id = $lessonId");
        $questions = app(\App\Services\Homework\MediaStorageService::class)->decorateQuestions(
            u::query("SELECT * FROM hw_questions WHERE lesson_id = $lessonId ORDER BY sort_order, part_no, question_no, id")
        );

        return response()->json((object) ['status' => 1, 'data' => ['lesson' => $lesson, 'questions' => $questions]]);
    }

    /**
     * Lưu toàn bộ câu hỏi của buổi (thay thế danh sách cũ)
     */
    public function saveQuestions(Request $request, $lessonId)
    {
        $lessonId = (int) $lessonId;
        $questions = is_array($request->questions) ? $request->questions : [];

        DB::transaction(function () use ($lessonId, $questions) {
            DB::delete("DELETE FROM hw_questions WHERE lesson_id = ?", [$lessonId]);
            foreach (array_values($questions) as $i => $q) {
                $row = $this->questionPayload($lessonId, (object) $q);
                $row['sort_order'] = $i + 1;
                u::insertSimpleRow($row, 'hw_questions');
            }
        });

        return response()->json((object) ['status' => 1, 'message' => 'Lưu câu hỏi thành công']);
    }

    /**
     * Giữ các khoá khác trong rubric_json (mô tả tranh đã duyệt...), chỉ cập nhật title/hint
     */
    private function rubricJson($q): string
    {
        $meta = json_decode($q->rubric_json ?? '', true) ?: [];
        $meta['title'] = $q->title ?? null;
        $meta['hint'] = $q->hint ?? null;
        return json_encode($meta, JSON_UNESCAPED_UNICODE);
    }

    /**
     * POST questions/{id}/caption { caption, status: draft|approved } – giáo viên sửa / duyệt mô tả tranh
     */
    public function saveCaption(Request $request, $id, PictureCaptionService $captions)
    {
        $caption = trim((string) $request->caption);
        if ($caption === '') {
            return response()->json((object) ['status' => 0, 'message' => 'Mô tả tranh không được để trống']);
        }
        try {
            $meta = $captions->save((int) $id, $caption, (string) $request->status, (int) Auth::user()->id);
        } catch (\Exception $e) {
            return response()->json((object) ['status' => 0, 'message' => $e->getMessage()]);
        }
        $message = $meta['caption_status'] === 'approved' ? 'Đã duyệt mô tả tranh' : 'Đã lưu bản nháp mô tả tranh';
        return response()->json((object) ['status' => 1, 'message' => $message, 'data' => $meta]);
    }

    /**
     * POST questions/{id}/caption/generate – AI tạo mô tả nháp cho 1 câu (chưa lưu, giáo viên xem rồi lưu)
     */
    public function generateCaption($id, PictureCaptionService $captions)
    {
        $q = u::first('SELECT * FROM hw_questions WHERE id = ' . (int) $id);
        if (!$q) {
            return response()->json((object) ['status' => 0, 'message' => 'Không tìm thấy câu hỏi']);
        }
        try {
            $r = $captions->generate($q);
        } catch (\Exception $e) {
            return response()->json((object) ['status' => 0, 'message' => 'AI chưa tạo được mô tả, vui lòng thử lại']);
        }
        return response()->json((object) ['status' => 1, 'message' => 'AI đã tạo mô tả – kiểm tra rồi bấm Duyệt', 'data' => ['caption' => $r['caption']]]);
    }

    private function lessonPayload(Request $request): array
    {
        return [
            'curriculum_id' => (int) $request->curriculum_id,
            'lesson_no' => (int) $request->lesson_no,
            'title' => $request->title ?: 'Buổi ' . (int) $request->lesson_no,
            'parts' => $request->parts,
            'content' => $request->content,
            'playlist_url' => $request->playlist_url,
            'test_video_url' => $request->test_video_url,
            'sample_video_url' => $request->sample_video_url,
            'material_url' => $request->material_url,
            'updated_at' => date('Y-m-d H:i:s'),
            'updator_id' => Auth::user()->id,
        ];
    }

    private function questionPayload(int $lessonId, $q): array
    {
        $now = date('Y-m-d H:i:s');
        return [
            'lesson_id' => $lessonId,
            'part_no' => isset($q->part_no) && $q->part_no !== '' ? (int) $q->part_no : null,
            'question_no' => isset($q->question_no) && $q->question_no !== '' ? (int) $q->question_no : null,
            'question_type' => $q->question_type ?? null,
            'prompt_text' => $q->prompt_text ?? null,
            'image_key' => $q->image_key ?? null,
            'keywords' => $q->keywords ?? null,
            'sample_answer' => $q->sample_answer ?? null,
            'video_offset' => isset($q->video_offset) && $q->video_offset !== '' ? (int) $q->video_offset : null,
            'max_score' => isset($q->max_score) ? (int) $q->max_score : 3,
            'rubric_json' => $this->rubricJson($q),
            'source' => $q->source ?? 'manual',
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}

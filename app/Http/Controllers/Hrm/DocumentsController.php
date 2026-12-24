<?php

namespace App\Http\Controllers\Hrm;

use App\Services\HrmAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Tệp hồ sơ nhân sự: lưu trong storage/app/hrm (không truy cập được bằng URL public), chỉ tải qua API có kiểm tra quyền */
class DocumentsController extends HrmBaseController
{
    const MAX_SIZE = 20971520; // 20MB
    const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'doc', 'docx', 'xls', 'xlsx'];

    public function upload(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $e = HrmAccess::findEmployee($request->input('employee_id'));
        if (!$e) return $this->fail('Không tìm thấy hồ sơ nhân sự');

        $type = $this->str($request, 'document_type', 30);
        if (!$type || !isset(HrmAccess::DOC_TYPES[$type])) return $this->fail('Vui lòng chọn loại giấy tờ');
        $contractId = (int)$request->input('contract_id') ?: null;
        $contract = $contractId ? DB::table('hrm_contracts')->where(['id' => $contractId, 'employee_id' => $e->id])->whereNull('deleted_at')->first() : null;
        if ($contractId && !$contract) return $this->fail('Hợp đồng không thuộc nhân sự này');
        if ($contract && $contract->sign_status !== 'signed' && (int)$contract->status !== 1) return $this->fail('Hợp đồng này đã huỷ');
        $signedDate = $this->date($request, 'signed_date');
        if ($signedDate === false || $signedDate > date('Y-m-d')) return $this->fail('Ngày ký không hợp lệ hoặc sau ngày hôm nay');
        $expiry = $this->date($request, 'expiry_date');
        if ($expiry === false) return $this->fail('Ngày hết hạn không hợp lệ');

        $file = $request->file('file');
        if (!$file || is_array($file) || !$file->isValid()) return $this->fail('Vui lòng chọn tệp hợp lệ');
        $size = $file->getSize();
        if ($size > self::MAX_SIZE) return $this->fail('Tệp vượt quá 20MB');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, self::EXTENSIONS, true)) return $this->fail('Chỉ nhận tệp PDF, ảnh, Word hoặc Excel');

        $name = mb_substr($file->getClientOriginalName(), -200);
        $path = $file->storeAs('hrm/' . $e->id, Str::random(32) . '.' . $ext, 'local');
        if (!$path) return $this->fail('Không lưu được tệp, vui lòng thử lại');

        $now = date('Y-m-d H:i:s');
        DB::table('hrm_employee_documents')->insert([
            'employee_id' => $e->id, 'contract_id' => $contractId, 'document_type' => $type,
            'title' => $this->str($request, 'title') ?: HrmAccess::DOC_TYPES[$type][0],
            'file_name' => $name, 'file_path' => $path, 'file_size' => $size, 'expiry_date' => $expiry,
            'creator_id' => Auth::id(), 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Có bản scan đã ký → hợp đồng chuyển Đã ký, khoá sửa nội dung
        if ($contract && $contract->sign_status !== 'signed') {
            DB::table('hrm_contracts')->where('id', $contract->id)->update([
                'sign_status' => 'signed', 'signed_date' => $signedDate ?: date('Y-m-d'), 'updated_at' => $now, 'updator_id' => Auth::id(),
            ]);
        }

        // Tải lên giấy tờ trong checklist → tự đánh dấu đã nộp
        list($json, $missing) = HrmAccess::packDocs(array_merge(json_decode($e->received_docs ?: '[]', true) ?: [], [$type]));
        DB::table('hrm_employee_profiles')->where('id', $e->id)->update(['received_docs' => $json, 'missing_count' => $missing]);
        return $this->ok(null, 'Đã tải tệp lên');
    }

    public function download($id)
    {
        if ($deny = $this->guard(HrmAccess::canView())) return $deny;
        $d = $this->find($id);
        if (!$d) return $this->fail('Không tìm thấy tệp hoặc bạn không có quyền xem');
        $path = Storage::disk('local')->path($d->file_path);
        if (!is_file($path)) return $this->fail('Tệp không còn trên máy chủ');
        return response()->download($path, 'hrm-' . $d->id . '.' . pathinfo($path, PATHINFO_EXTENSION), ['X-Content-Type-Options' => 'nosniff']);
    }

    public function delete(Request $request)
    {
        if ($deny = $this->guard(HrmAccess::canManage())) return $deny;
        $d = $this->find($request->input('id'));
        if (!$d) return $this->fail('Không tìm thấy tệp hoặc bạn không có quyền xoá');
        DB::table('hrm_employee_documents')->where('id', $d->id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        // Xoá hết bản scan → hợp đồng quay lại trước khi ký
        if ($d->contract_id && !DB::table('hrm_employee_documents')->where('contract_id', $d->contract_id)->whereNull('deleted_at')->exists()) {
            DB::table('hrm_contracts')->where('id', $d->contract_id)->update([
                'sign_status' => DB::raw("IF(printed_at IS NULL, 'draft', 'waiting')"), 'signed_date' => null, 'updator_id' => Auth::id(),
            ]);
        }
        return $this->ok(null, 'Đã xoá tệp');
    }

    private function find($id)
    {
        $d = DB::selectOne('SELECT * FROM hrm_employee_documents WHERE id = ? AND deleted_at IS NULL', [(int)$id]);
        if (!$d || !HrmAccess::findEmployee($d->employee_id)) return null;
        return HrmAccess::isSensitiveDoc($d) && !HrmAccess::canSalary() ? null : $d;
    }
}

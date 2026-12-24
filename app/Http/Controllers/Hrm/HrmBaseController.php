<?php

namespace App\Http\Controllers\Hrm;

use App\Http\Controllers\Controller;
use App\Services\HrmAccess;

abstract class HrmBaseController extends Controller
{
    protected function ok($data = null, $message = '')
    {
        return response()->json((object)['status' => 1, 'message' => $message, 'data' => $data]);
    }

    protected function fail($message)
    {
        return response()->json((object)['status' => 0, 'message' => $message, 'data' => null]);
    }

    /** Trả về response lỗi nếu chưa migrate / thiếu quyền, null nếu được phép */
    protected function guard($allowed)
    {
        if (!$allowed) {
            return response()->json((object)['status' => 0, 'message' => 'Bạn không có quyền thực hiện chức năng này', 'data' => null], 403);
        }
        return HrmAccess::ready() ? null : $this->fail('Module HRM chưa được khởi tạo dữ liệu (chưa chạy migration)');
    }

    protected function str($request, $key, $max = 255)
    {
        $v = $request->input($key);
        $v = is_scalar($v) ? trim((string)$v) : '';
        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    /** yyyy-mm-dd hợp lệ → chuỗi; trống → null; sai → false */
    protected function date($request, $key)
    {
        $v = $this->str($request, $key, 10);
        if ($v === null) return null;
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $v : false;
    }

    protected function money($request, $key)
    {
        $v = $request->input($key);
        return is_numeric($v) && $v >= 0 ? (int)$v : null;
    }

    protected function like($keyword)
    {
        return '%' . addcslashes($keyword, '%_\\') . '%';
    }
}

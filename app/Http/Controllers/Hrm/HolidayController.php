<?php

namespace App\Http\Controllers\Hrm;

use App\Http\Controllers\Controller;
use App\Models\HrmHoliday;
use App\Services\Hrm\HrmScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/**
 * Ngày nghỉ lễ / làm online toàn công ty của nhân sự (ảnh hưởng công chuẩn và bảng chấm công)
 */
class HolidayController extends Controller
{
    public function list()
    {
        return response()->json(HrmHoliday::orderBy('start_date', 'desc')->get());
    }

    public function add(Request $request)
    {
        return $this->save($request, new HrmHoliday(), 'Thêm ngày nghỉ lễ thành công');
    }

    public function update(Request $request, $id)
    {
        return $this->save($request, HrmHoliday::findOrFail((int) $id), 'Cập nhật ngày nghỉ lễ thành công');
    }

    public function delete($id)
    {
        if (!HrmScopeService::isHrmAdmin(Auth::user())) {
            return $this->denied();
        }
        HrmHoliday::findOrFail((int) $id)->delete();

        return response()->json(['status' => 1, 'message' => 'Xóa ngày nghỉ lễ thành công']);
    }

    private function save(Request $request, HrmHoliday $holiday, string $message)
    {
        if (!HrmScopeService::isHrmAdmin(Auth::user())) {
            return $this->denied();
        }
        $validator = $this->validator($request);
        if ($validator->fails()) {
            return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
        }

        $holiday->fill([
            'name' => trim($request->name),
            'start_date' => date('Y-m-d', strtotime($request->start_date)),
            'end_date' => date('Y-m-d', strtotime($request->end_date)),
            'type' => $request->type,
            'employee_types' => implode(',', array_unique($request->employee_types)),
            'note' => $request->note,
            'status' => $request->status ? 1 : 0,
            'updated_by' => Auth::id(),
        ]);
        if (!$holiday->exists) {
            $holiday->created_by = Auth::id();
        }
        $holiday->save();

        return response()->json(['status' => 1, 'message' => $message, 'data' => $holiday]);
    }

    private function validator(Request $request)
    {
        return Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'type' => 'required|in:' . HrmHoliday::TYPE_OFF . ',' . HrmHoliday::TYPE_ONLINE,
            'employee_types' => 'required|array|min:1',
            'employee_types.*' => 'in:' . implode(',', HrmHoliday::EMPLOYEE_TYPES),
            'note' => 'nullable|string|max:255',
        ], [
            'name.required' => 'Vui lòng nhập tên ngày nghỉ',
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu',
            'end_date.required' => 'Vui lòng chọn ngày kết thúc',
            'end_date.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu',
            'employee_types.required' => 'Vui lòng chọn ít nhất 1 loại nhân sự áp dụng',
        ]);
    }

    private function denied()
    {
        return response()->json(['status' => 0, 'message' => 'Bạn không có quyền cấu hình ngày nghỉ lễ!'], 403);
    }
}

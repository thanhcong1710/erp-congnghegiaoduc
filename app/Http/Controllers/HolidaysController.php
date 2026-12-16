<?php

namespace App\Http\Controllers;

use App\User;
use App\Http\Controllers\Controller;
use App\Models\LogStudents;
use App\Providers\UtilityServiceProvider as u;
use App\Services\HolidayScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HolidaysController extends Controller
{
    /**
     * @var HolidayScheduleService
     */
    protected $holidayScheduleService;

    public function __construct(HolidayScheduleService $holidayScheduleService)
    {
        $this->holidayScheduleService = $holidayScheduleService;
    }
    public function list(Request $request)
    {
        $keyword = isset($request->keyword) ? $request->keyword : '';
        $status = isset($request->status) ? $request->status : [];

        $pagination = (object)$request->pagination;
        $page = isset($pagination->cpage) ? (int) $pagination->cpage : 1;
        $limit = isset($pagination->limit) ? (int) $pagination->limit : 20;
        $offset = $page == 1 ? 0 : $limit * ($page-1);
        $limitation =  $limit > 0 ? " LIMIT $offset, $limit": "";
        $cond = " 1 ";
        
        if ($keyword !== '') {
            $cond .= " AND (s.name LIKE '%$keyword%' OR s.code LIKE '%$keyword%')";
        }
        if (!empty($status)) {
            $cond .= " AND s.status IN (".implode(",",$status).")";
        }
        
        $order_by = " ORDER BY s.id DESC ";

        $total = u::first("SELECT count(s.id) AS total 
            FROM public_holiday AS s WHERE $cond");
        
        $list = u::query("SELECT s.*, IF(s.start_date > CURRENT_DATE , 0, 1) AS disabled_delete
            FROM public_holiday AS s 
            WHERE $cond $order_by $limitation");
        $data = u::makingPagination($list, $total->total, $page, $limit);
        return response()->json($data);
    }

    public function add(Request $request)
    {
        $validation = $this->validateAndNormalizeDates(
            data_get($request, 'holiday.start_date'),
            data_get($request, 'holiday.end_date')
        );
        if (!$validation['valid']) {
            return response()->json([
                'status'  => 0,
                'message' => $validation['message'],
            ]);
        }

        $start_date = $validation['start_date'];
        $end_date = $validation['end_date'];
        $branchIds = $this->extractSelectedIds($request->branches);
        $productIds = $this->extractSelectedIds($request->products);
        $status = (int) (bool) data_get($request, 'holiday.status');
        $actorId = Auth::user() ? (int) Auth::user()->id : null;

        $shiftSummary = DB::transaction(function () use ($request, $start_date, $end_date, $branchIds, $productIds, $status, $actorId) {
            u::insertSimpleRow([
                'name'       => data_get($request, 'holiday.name'),
                'start_date' => $start_date,
                'end_date'   => $end_date,
                'products'   => implode(',', $productIds),
                'branch_id'  => implode(',', $branchIds),
                'created_at' => date('Y-m-d H:i:s'),
                'creator_id' => $actorId,
                'status'     => $status,
            ], 'public_holiday');

            if ($status === 1) {
                return $this->holidayScheduleService->shiftSchedulesForHoliday(
                    $start_date,
                    $end_date,
                    $branchIds,
                    $productIds,
                    $actorId
                );
            }

            return null;
        });

        $message = 'Thêm mới ngày nghỉ lễ thành công';
        if ($shiftSummary && $shiftSummary['affected_classes'] > 0) {
            $message .= sprintf(
                ' (đã giãn lịch cho %d lớp, xóa %d buổi trùng và thêm %d buổi bù)',
                $shiftSummary['affected_classes'],
                $shiftSummary['deleted_schedules'],
                $shiftSummary['added_schedules']
            );
        }

        return response()->json([
            'status'        => 1,
            'message'       => $message,
            'shift_summary' => $shiftSummary,
        ]);
    }

    public function delete(Request $request){
        $holiday_id = data_get($request, 'holiday_id');
        u::query("DELETE FROM public_holiday WHERE id=$holiday_id");
        $result = array(
            'status' => 1,
            'message' => 'Xóa ngày nghỉ lễ thành công.'
        );
        return response()->json($result);
    } 

    public function show(Request $request,$id)
    {
        $holiday = u::first("SELECT * FROM public_holiday WHERE id = $id");
        $branches = u::query("SELECT b.*, 0 AS selected 
            FROM branches AS b WHERE b.status=1");
        foreach($branches AS $k=> $branch){
            if(in_array($branch->id, explode(',',$holiday->branch_id))){
                $branches[$k]->selected = true;
            }
        }
        $products = u::query("SELECT p.*, 0 AS selected 
            FROM products AS p WHERE p.status=1");
        foreach($products AS $k=> $product){
            if(in_array($product->id, explode(',',$holiday->products))){
                $products[$k]->selected = true;
            }
        }
        return response()->json([
            'holiday'=>$holiday,
            'branches'=>$branches,
            'products'=>$products,
        ]);
    }

    public function update(Request $request)
    {
        $validation = $this->validateAndNormalizeDates(
            data_get($request, 'holiday.start_date'),
            data_get($request, 'holiday.end_date')
        );
        if (!$validation['valid']) {
            return response()->json([
                'status'  => 0,
                'message' => $validation['message'],
            ]);
        }

        $start_date = $validation['start_date'];
        $end_date = $validation['end_date'];
        $branchIds = $this->extractSelectedIds($request->branches);
        $productIds = $this->extractSelectedIds($request->products);
        $status = (int) (bool) data_get($request, 'holiday.status');
        $actorId = Auth::user() ? (int) Auth::user()->id : null;
        $holidayId = (int) data_get($request, 'holiday.id');

        $shiftSummary = DB::transaction(function () use ($request, $holidayId, $start_date, $end_date, $branchIds, $productIds, $status, $actorId) {
            u::updateSimpleRow([
                'name'       => data_get($request, 'holiday.name'),
                'start_date' => $start_date,
                'end_date'   => $end_date,
                'products'   => implode(',', $productIds),
                'branch_id'  => implode(',', $branchIds),
                'status'     => $status,
                'updated_at' => date('Y-m-d H:i:s'),
                'updator_id' => $actorId,
            ], ['id' => $holidayId], 'public_holiday');

            if ($status === 1) {
                return $this->holidayScheduleService->shiftSchedulesForHoliday(
                    $start_date,
                    $end_date,
                    $branchIds,
                    $productIds,
                    $actorId
                );
            }

            return null;
        });

        $message = 'Cập nhật thông tin ngày nghỉ lễ thành công';
        if ($shiftSummary && $shiftSummary['affected_classes'] > 0) {
            $message .= sprintf(
                ' (đã giãn lịch cho %d lớp, xóa %d buổi trùng và thêm %d buổi bù)',
                $shiftSummary['affected_classes'],
                $shiftSummary['deleted_schedules'],
                $shiftSummary['added_schedules']
            );
        }

        return response()->json([
            'status'        => 1,
            'message'       => $message,
            'shift_summary' => $shiftSummary,
        ]);
    }

    /**
     * Kiểm tra ngày bắt đầu / kết thúc hợp lệ và không nằm trong quá khứ.
     *
     * @param mixed $startDateRaw
     * @param mixed $endDateRaw
     * @return array
     */
    protected function validateAndNormalizeDates($startDateRaw, $endDateRaw): array
    {
        if (empty($startDateRaw) || empty($endDateRaw)) {
            return [
                'valid'   => false,
                'message' => 'Ngày bắt đầu và ngày kết thúc không được để trống.',
            ];
        }

        $startTs = strtotime((string) $startDateRaw);
        $endTs = strtotime((string) $endDateRaw);

        if ($startTs === false || $endTs === false) {
            return [
                'valid'   => false,
                'message' => 'Định dạng ngày nghỉ lễ không hợp lệ.',
            ];
        }

        $startDate = date('Y-m-d', $startTs);
        $endDate = date('Y-m-d', $endTs);
        $today = date('Y-m-d');

        if ($startDate < $today || $endDate < $today) {
            return [
                'valid'   => false,
                'message' => 'Không được chọn ngày nghỉ lễ trong quá khứ.',
            ];
        }

        if ($endDate < $startDate) {
            return [
                'valid'   => false,
                'message' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
            ];
        }

        return [
            'valid'      => true,
            'start_date' => $startDate,
            'end_date'   => $endDate,
        ];
    }

    /**
     * Lấy danh sách ID các mục được chọn từ request.
     *
     * @param mixed $items
     * @return array
     */
    protected function extractSelectedIds($items): array
    {
        $ids = [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (data_get($item, 'selected')) {
                    $id = (int) data_get($item, 'id');
                    if ($id > 0) {
                        $ids[] = $id;
                    }
                }
            }
        }

        return array_values(array_unique($ids));
    }
}

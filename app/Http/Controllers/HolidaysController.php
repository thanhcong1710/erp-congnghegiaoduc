<?php

namespace App\Http\Controllers;

use App\User;
use App\Http\Controllers\Controller;
use App\Models\LogStudents;
use App\Providers\UtilityServiceProvider as u;
use App\Services\ContractEndDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HolidaysController extends Controller
{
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
        list($valid, $errorMsg, $startDate, $endDate) = $this->validateHolidayDates(
            data_get($request, 'holiday.start_date'),
            data_get($request, 'holiday.end_date')
        );
        if (!$valid) {
            return response()->json([
                'status' => 0,
                'message' => $errorMsg,
            ]);
        }

        $branch_id = '';
        foreach((array)$request->branches AS $branch){
            if(data_get($branch,'selected')){
                $branch_id.= $branch_id ? ','. data_get($branch,'id') : data_get($branch,'id');
            }
        }
        $products = '';
        foreach((array)$request->products AS $product){
            if(data_get($product,'selected')){
                $products.= $products ? ','. data_get($product,'id') : data_get($product,'id');
            }
        }
        $status = (int)data_get($request, 'holiday.status');
        $holiday_id = u::insertSimpleRow(array(
            'name' => data_get($request, 'holiday.name'),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'products' => $products,
            'branch_id' => $branch_id,
            'created_at'=>date('Y-m-d H:i:s'),
            'creator_id'=>Auth::user()->id,
            'status' => $status,
        ), 'public_holiday');

        if ($status > 0 && $branch_id !== '' && $products !== '') {
            $this->syncAfterHolidayChange(explode(',', $branch_id), explode(',', $products));
        }

        $result = array(
            'status' => 1,
            'message' => 'Thêm mới ngày nghỉ lễ thành công'
        );
        return response()->json($result);
    }

    public function delete(Request $request){
        $holiday_id = (int)data_get($request, 'holiday_id');
        $oldHoliday = $holiday_id ? u::first("SELECT * FROM public_holiday WHERE id=$holiday_id") : null;
        u::query("DELETE FROM public_holiday WHERE id=$holiday_id");

        if ($oldHoliday && (int)$oldHoliday->status > 0 && $oldHoliday->end_date >= date('Y-m-d')) {
            $this->syncAfterHolidayChange(
                explode(',', (string)$oldHoliday->branch_id),
                explode(',', (string)$oldHoliday->products)
            );
        }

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
        list($valid, $errorMsg, $startDate, $endDate) = $this->validateHolidayDates(
            data_get($request, 'holiday.start_date'),
            data_get($request, 'holiday.end_date')
        );
        if (!$valid) {
            return response()->json([
                'status' => 0,
                'message' => $errorMsg,
            ]);
        }

        $holiday_id = (int)data_get($request, 'holiday.id');
        $oldHoliday = $holiday_id ? u::first("SELECT * FROM public_holiday WHERE id=$holiday_id") : null;

        $branch_id = '';
        foreach((array)$request->branches AS $branch){
            if(data_get($branch,'selected')){
                $branch_id.= $branch_id ? ','. data_get($branch,'id') : data_get($branch,'id');
            }
        }
        $products = '';
        foreach((array)$request->products AS $product){
            if(data_get($product,'selected')){
                $products.= $products ? ','. data_get($product,'id') : data_get($product,'id');
            }
        }
        u::updateSimpleRow(array(
            'name' => data_get($request, 'holiday.name'),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'products' => $products,
            'branch_id' => $branch_id,
            'status' => (int)data_get($request, 'holiday.status'),
            'updated_at'=>date('Y-m-d H:i:s'),
            'updator_id'=>Auth::user()->id,
        ),array('id'=>$holiday_id), 'public_holiday');

        $affectedBranches = array_merge(
            $oldHoliday ? explode(',', (string)$oldHoliday->branch_id) : [],
            explode(',', $branch_id)
        );
        $affectedProducts = array_merge(
            $oldHoliday ? explode(',', (string)$oldHoliday->products) : [],
            explode(',', $products)
        );
        $this->syncAfterHolidayChange($affectedBranches, $affectedProducts);

        $result = array(
            'status' => 1,
            'message' => 'Cập nhật thông tin ngày nghỉ lễ thành công'
        );
        return response()->json($result);
    }

    public function updateEnrolmentLastDate(){
        $list = u::query("SELECT id, status, class_id FROM contracts WHERE status IN (1,2,3,4,5,6)");
        foreach($list AS $row){
            if ((int)$row->status === 6 && (int)$row->class_id > 0) {
                u::updateDoneSessions((int)$row->id);
            }
            ContractEndDate::safeUpdate((int)$row->id);
        }
        return response()->json([
            'status' => 1,
            'message' => 'Tính lại ngày học cuối thành công'
        ]);
    }

    public function processHolidaysClass($start_date=null, $class_id=null){
        $start_date = $start_date ? date('Y-m-d', strtotime($start_date)) : date('Y-m-d');
        $cond = "";
        if ($class_id) {
            $cond = " AND id=" . (int)$class_id;
        }
        $list_class = u::query("SELECT * FROM classes WHERE status=1 AND (cls_enddate >= '$start_date' OR EXISTS (SELECT 1 FROM schedules s WHERE s.class_id = classes.id AND s.status = 1 AND s.class_date >= '$start_date')) $cond");
        foreach ($list_class as $class) {
            $this->syncClassSchedules($class, $start_date);
        }
        return "ok";
    }

    private function validateHolidayDates($startDate, $endDate)
    {
        if (empty($startDate) || !strtotime($startDate)) {
            return [false, 'Ngày bắt đầu không hợp lệ.', null, null];
        }
        if (empty($endDate) || !strtotime($endDate)) {
            return [false, 'Ngày kết thúc không hợp lệ.', null, null];
        }
        $today = date('Y-m-d');
        $normStart = date('Y-m-d', strtotime($startDate));
        $normEnd = date('Y-m-d', strtotime($endDate));

        if ($normStart < $today) {
            return [false, 'Ngày bắt đầu không được là ngày trong quá khứ.', $normStart, $normEnd];
        }
        if ($normEnd < $today) {
            return [false, 'Ngày kết thúc không được là ngày trong quá khứ.', $normStart, $normEnd];
        }
        if ($normEnd < $normStart) {
            return [false, 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.', $normStart, $normEnd];
        }
        return [true, '', $normStart, $normEnd];
    }

    /**
     * Tự động giãn ngày và xóa các lịch học trùng ngày nghỉ lễ cho lớp học & hợp đồng bị ảnh hưởng.
     */
    private function syncAfterHolidayChange(array $branchIds, array $productIds)
    {
        $branchIds = array_values(array_unique(array_filter(array_map('intval', $branchIds))));
        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        if (empty($branchIds) || empty($productIds)) {
            return;
        }

        $today = date('Y-m-d');
        $branchIn = implode(',', $branchIds);
        $productIn = implode(',', $productIds);

        // 1. Giãn lịch học lớp (schedules) & xóa các buổi trùng ngày nghỉ lễ / trùng ngày
        $classes = u::query("SELECT * FROM classes
            WHERE status = 1
              AND branch_id IN ($branchIn)
              AND product_id IN ($productIn)
              AND (
                  cls_enddate >= '$today'
                  OR EXISTS (SELECT 1 FROM schedules s WHERE s.class_id = classes.id AND s.status = 1 AND s.class_date >= '$today')
              )");
        foreach ($classes as $class) {
            $this->syncClassSchedules($class, $today);
        }

        // 2. Xóa các lịch học sinh (schedule_has_student) chưa chốt (status = 0) bị trùng ngày nghỉ lễ
        u::query("DELETE s FROM schedule_has_student AS s
            WHERE s.branch_id IN ($branchIn)
              AND s.product_id IN ($productIn)
              AND s.class_date >= '$today'
              AND s.status = 0
              AND EXISTS (
                  SELECT 1 FROM public_holiday AS p
                  WHERE p.status > 0
                    AND FIND_IN_SET(s.branch_id, p.branch_id) > 0
                    AND FIND_IN_SET(s.product_id, p.products) > 0
                    AND s.class_date >= p.start_date
                    AND s.class_date <= p.end_date
              )");

        // 3. Tự động giãn ngày kết thúc hợp đồng (enrolment_last_date & end_date)
        $contracts = u::query("SELECT id, status, class_id
            FROM contracts
            WHERE status IN (1, 2, 3, 4, 5, 6)
              AND branch_id IN ($branchIn)
              AND product_id IN ($productIn)");
        foreach ($contracts as $contract) {
            if ((int)$contract->status === 6 && (int)$contract->class_id > 0) {
                u::updateDoneSessions((int)$contract->id);
            }
            ContractEndDate::safeUpdate((int)$contract->id);
        }
    }

    /**
     * Đồng bộ lại lịch học tương lai của 1 lớp:
     * - Giữ nguyên số buổi học tương lai, bỏ qua ngày nghỉ lễ (tự động giãn ngày cuối lớp)
     * - Xóa các lịch trùng ngày nghỉ lễ hoặc trùng lặp ngày
     * - Giữ nguyên id các buổi không đổi và đánh lại subject_stt, class_stt
     */
    private function syncClassSchedules($class, $today)
    {
        $classId = (int)data_get($class, 'id');
        if ($classId <= 0) {
            return;
        }

        $arrDay = [];
        foreach (explode(',', (string)data_get($class, 'class_day')) as $d) {
            $d = (int)trim($d);
            if ($d >= 2 && $d <= 8) {
                $arrDay[] = $d;
            }
        }
        $arrDay = array_values(array_unique($arrDay));
        if (empty($arrDay)) {
            return;
        }

        $existingFuture = u::query("SELECT id, class_date
            FROM schedules
            WHERE class_id = $classId
              AND status = 1
              AND class_date >= '$today'
            ORDER BY class_date ASC, id ASC");
        if (empty($existingFuture)) {
            return;
        }

        $distinctDates = [];
        foreach ($existingFuture as $row) {
            $distinctDates[$row->class_date] = true;
        }
        $futureCount = count($distinctDates);
        if ($futureCount <= 0) {
            return;
        }

        $holidays = u::getPublicHolidays((int)data_get($class, 'branch_id'), (int)data_get($class, 'product_id'));
        $clsStart = data_get($class, 'cls_startdate');
        $fromDate = (!empty($clsStart) && $clsStart > $today) ? $clsStart : $today;

        $dataSessions = u::calculatorSessionsByNumberOfSessions($fromDate, $futureCount, $holidays, $arrDay);
        $newDates = data_get($dataSessions, 'dates', []);
        if (empty($newDates)) {
            return;
        }

        $newDateSet = array_flip($newDates);
        $keptDates = [];
        $deleteIds = [];
        foreach ($existingFuture as $row) {
            if (isset($newDateSet[$row->class_date]) && !isset($keptDates[$row->class_date])) {
                $keptDates[$row->class_date] = true;
            } else {
                $deleteIds[] = (int)$row->id;
            }
        }

        if (!empty($deleteIds)) {
            DB::table('schedules')->whereIn('id', $deleteIds)->delete();
        }

        $inserted = false;
        $now = date('Y-m-d H:i:s');
        foreach ($newDates as $dateStr) {
            if (!isset($keptDates[$dateStr])) {
                u::insertSimpleRow([
                    'class_date' => $dateStr,
                    'class_id' => $classId,
                    'status' => 1,
                    'created_at' => $now,
                    'teacher_id' => data_get($class, 'teacher_id'),
                    'branch_id' => data_get($class, 'branch_id'),
                    'cm_id' => data_get($class, 'cm_id'),
                ], 'schedules');
                $inserted = true;
            }
        }

        if (!empty($deleteIds) || $inserted) {
            $totalCycles = max(1, (int)data_get($class, 'total_cycles', 1));
            $arrSubject = u::query("SELECT * FROM subject_has_class WHERE class_id = $classId ORDER BY stt");
            if (!empty($arrSubject)) {
                for ($i = 1; $i <= $totalCycles; $i++) {
                    foreach ($arrSubject as $subject) {
                        if ((int)$subject->session > 0) {
                            u::query("UPDATE schedules SET subject_id = " . (int)$subject->subject_id . " WHERE subject_id IS NULL AND status = 1 AND class_id = $classId ORDER BY class_date LIMIT " . (int)$subject->session);
                        }
                    }
                }
            }

            $arrSchedule = u::query("SELECT id, subject_id FROM schedules WHERE status = 1 AND class_id = $classId ORDER BY class_date ASC, id ASC");
            $tmpSubject = 0;
            $subjectStt = 0;
            $classStt = 0;
            foreach ($arrSchedule as $row) {
                if ($tmpSubject != $row->subject_id) {
                    $tmpSubject = $row->subject_id;
                    $subjectStt = 0;
                }
                $subjectStt++;
                $classStt++;
                u::updateSimpleRow(['subject_stt' => $subjectStt, 'class_stt' => $classStt], ['id' => $row->id], 'schedules');
            }

            $newEndDate = end($newDates);
            if ($newEndDate && $newEndDate !== data_get($class, 'cls_enddate')) {
                u::updateSimpleRow(['cls_enddate' => $newEndDate, 'updated_at' => $now], ['id' => $classId], 'classes');
            }
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\User;
use App\Http\Controllers\Controller;
use App\Models\LogStudents;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClassesController extends Controller
{
    public function loadClasses(Request $request)
    {
        $data = [];
        $branch_id = (int)$request->branch_id;
        $product_id = (int)$request->product_id;
        $status_filter = isset($request->class_status) ? (int) $request->class_status : 0;
        
        $cond = " c.branch_id = $branch_id AND c.product_id = $product_id ";
        if ($status_filter == 1) { 
            $cond .= " AND c.status = 1 AND c.cls_startdate >= CURDATE() ";
        } elseif ($status_filter == 2) { 
            $cond .= " AND c.status = 1 AND c.cls_startdate < CURDATE() AND c.cls_enddate >= CURDATE() ";
        } elseif ($status_filter == 3) { 
            $cond .= " AND c.status = 1 AND c.cls_enddate < CURDATE() ";
        }

        // Lớp đã kết thúc: hiện luôn ngày khai giảng (KG) và ngày học buổi cuối (theo lịch thực tế)
        $query = "SELECT CONCAT(999, c.id) AS id, 
            c.id AS item_id, 
            'class' AS item_type, 
            c.cls_name,
            CONCAT('<b style=\"font-size: 16px\">', c.cls_name, '</b> (', 
                IF((SELECT COUNT(id) FROM contracts WHERE class_id = c.id ) >= c.max_students, 
                    CONCAT('<b style=\"color:red\">', (SELECT COUNT(id) FROM contracts WHERE class_id = c.id ), '</b>/', c.max_students),
                    CONCAT('<b>', (SELECT COUNT(id) FROM contracts WHERE class_id = c.id ), '</b>/', c.max_students)
                ), 
                ' <i class=\"fa-regular fa-calendar mx-1 text-primary\"></i>', 
                IF(COALESCE(ls.last_date, c.cls_enddate) < CURDATE(),
                    CONCAT('KG: <b>', DATE_FORMAT(c.cls_startdate, '%d/%m/%Y'), '</b> → Buổi cuối: <b style=\"color:#ea5455\">', DATE_FORMAT(COALESCE(ls.last_date, c.cls_enddate), '%d/%m/%Y'), '</b>'),
                    c.cls_startdate), 
            ')') AS `text`, 
            c.cls_startdate, 
            COALESCE(ls.last_date, c.cls_enddate) AS last_date, 
            0 AS parent_id, 
            IF(c.cm_id > 0, 
                IF(c.status = 0, 
                    'fa-regular fa-rectangle-xmark fa-fw', 
                    IF((SELECT COUNT(u.id) FROM users u LEFT JOIN sessions s ON u.id = s.teacher_id WHERE u.status > 0 AND s.class_id = c.id) > 0, 'fa-solid fa-file-lines fa-fw', 'fa-solid fa-triangle-exclamation fa-fw')), 'fa-solid fa-user-xmark fa-fw') AS icon, 
            c.status 
        FROM classes AS c 
            LEFT JOIN (
                SELECT sc.class_id, MAX(sc.class_date) AS last_date 
                FROM schedules AS sc 
                    INNER JOIN classes AS c ON c.id = sc.class_id 
                WHERE sc.status = 1 AND $cond 
                GROUP BY sc.class_id
            ) AS ls ON ls.class_id = c.id 
        WHERE $cond 
        ORDER BY REGEXP_REPLACE(c.cls_name, '[0-9]+$', '') DESC, CAST(REGEXP_REPLACE(c.cls_name, '^[^0-9]+', '') AS UNSIGNED) DESC ";
        $class = u::query($query);
        if (count($class)) {
            foreach ($class as $item) {
                $item->value = $item->id;
                $item->opened = true;
                $item->selected = false;
                $item->disabled = false;
                $item->loading = false;
                $item->children = [];
            }
            $classes = u::get_tree_data($class);
            if ($classes) {
                foreach ($classes as $cls) {
                    if ($cls) {
                        $data[] = $cls;
                    }
                }
            }
        }
        return response()->json($data);
    }

    public function save(Request $request)
    {
        $class_day = $request->class_day;
        $arr_day = [];
        if(!empty($class_day)){
            foreach($class_day AS $k=>$row){
                if($row){
                    $arr_day[] = (int)(str_replace('day_','',$k));
                }
            }
        }
        $holidays = u::getPublicHolidays(data_get($request,'branch_id'), data_get($request,'product_id'));
        $start_date = data_get($request,'start_date');
        $data_sessions = u::calculatorSessionsByNumberOfSessions($start_date, data_get($request,'session'), $holidays, $arr_day);
        // $subjects = data_get($request,'subjects');
        $subjects = ["0"=> (object)['id'=>1,'session'=>data_get($request,'session'), 'stt'=>1]];
            
        if($request->is_edit){
            $class_id = data_get($request,'class_id');
            $old_class_info = u::first("SELECT cls_startdate, class_day FROM classes WHERE id = $class_id");
            $old_startdate = $old_class_info ? $old_class_info->cls_startdate : null;
            $old_class_day = $old_class_info ? $old_class_info->class_day : null;
            u::query("DELETE FROM sessions WHERE class_id= $class_id");
            u::query("DELETE FROM subject_has_class WHERE class_id= $class_id");
            u::query("DELETE FROM schedules WHERE class_id= $class_id");
            foreach($arr_day AS $session){
                u::insertSimpleRow(array(
                    'class_id'=> $class_id,
                    'shift_id'=> data_get($request,'shift_id'),
                    'room_id'=> data_get($request,'room_id'),
                    'teacher_id'=> data_get($request,'teacher_id'),
                    'class_day'=> $session,
                    'status'=> 1,
                    'branch_id'=> data_get($request,'branch_id'),
                    'created_at'=> date('Y-m-d H:i:s'),
                    'creator_id'=> Auth::user()->id
                ),'sessions');
            }
            foreach($subjects AS $subject){
                u::insertSimpleRow(array(
                    'class_id'=> $class_id,
                    'subject_id'=> data_get($subject,'id'),
                    'session'=> data_get($subject,'session'),
                    'stt'=> data_get($subject,'stt'),
                    'created_at'=> date('Y-m-d H:i:s')
                ),'subject_has_class');
            }
            $i=0;
            foreach(data_get($data_sessions, 'dates') AS $row){
                $i++;
                u::insertSimpleRow(array(
                    'class_date'=> $row,
                    'class_id'=> $class_id,
                    'status'=> 1,
                    'created_at'=> date('Y-m-d H:i:s'),
                    'teacher_id'=> data_get($request,'teacher_id'),
                    'branch_id'=> data_get($request,'branch_id'),
                    'cm_id'=> data_get($request,'cm_id'),
                    'subject_stt' =>$i
                ),'schedules');
            }
            $arr_schedule = u::query("SELECT * FROM schedules WHERE status= 1 AND class_id= $class_id ORDER BY class_date");
            
            $arr_subject = u::query("SELECT * FROM subject_has_class WHERE class_id=$class_id ORDER BY stt");
            if(count($arr_subject) > 1){
                for($i=1;$i<= data_get($request,'total_cycles');$i++){
                    foreach($arr_subject AS $subject){
                        u::query("UPDATE schedules set subject_id = $subject->subject_id WHERE subject_id IS NULL AND status= 1 AND class_id= $class_id ORDER BY class_date LIMIT $subject->session");
    
                    }
                    $tmp_subject = 0;
                    $subject_stt = 0;
                    $class_stt = 0;
                    foreach($arr_schedule AS $row){
                        if($tmp_subject != $row->subject_id){
                            $tmp_subject = $row->subject_id;
                            $subject_stt = 0;
                        }
                        $subject_stt++;
                        $class_stt++;
                        u::updateSimpleRow(array('subject_stt'=>$subject_stt, 'class_stt'=>$class_stt), array('id'=>$row->id),'schedules');
                    }
                }
            }

            $new_class_day = implode(",", $arr_day);

            u::updateSimpleRow(array(
                'branch_id'=> data_get($request,'branch_id'),
                'teacher_id'=> data_get($request,'teacher_id'),
                'cls_name'=> data_get($request,'title'),
                'code'=> data_get($request,'code'),
                'product_id'=> data_get($request,'product_id'),
                'program_id'=> data_get($request,'program_id'),
                'cm_id'=> data_get($request,'cm_id'),
                'cls_startdate'=> data_get($request,'start_date'),
                'cls_enddate'=> data_get($data_sessions,'end_date'),
                'class_day'=> $new_class_day,
                'max_students'=> data_get($request,'max_students'),
                'updated_at'=> date('Y-m-d H:i:s'),
                'updator_id'=> Auth::user()->id,
                'status'=> data_get($request,'status'),
                'type'=> 1,
                'is_online' =>data_get($request,'is_online'),
                'total_cycles'=> data_get($request,'total_cycles'),
                'type_fee'=> data_get($request,'type_fee'),
            ), array('id'=>data_get($request,'class_id')), 'classes');

            // Cập nhật enrolment_start_date cho các contracts thuộc lớp này nếu ngày khai giảng có thay đổi
            $start_date = data_get($request, 'start_date');
            if ($start_date && $start_date != $old_startdate) {
                u::query("UPDATE contracts SET enrolment_start_date = '$start_date' WHERE class_id = $class_id");
                if($start_date >= date('Y-m-d')){
                    u::query("UPDATE contracts SET done_sessions=0,left_sessions =summary_sessions WHERE class_id = $class_id");
                    u::query("DELETE FROM schedule_has_student WHERE class_id=$class_id");
                }
            }

            if (($start_date && $start_date != $old_startdate) || ($new_class_day != $old_class_day)) {
                u::updateAgreementsFirst8thSessionDateForClass($class_id);
            }

        }else{
            $class_id = u::insertSimpleRow(array(
                'branch_id'=> data_get($request,'branch_id'),
                'teacher_id'=> data_get($request,'teacher_id'),
                'cls_name'=> data_get($request,'title'),
                'code'=> data_get($request,'code'),
                'product_id'=> data_get($request,'product_id'),
                'program_id'=> data_get($request,'program_id'),
                'cm_id'=> data_get($request,'cm_id'),
                'cls_startdate'=> data_get($request,'start_date'),
                'cls_enddate'=> data_get($data_sessions,'end_date'),
                'class_day'=> implode(",", $arr_day),
                'max_students'=> data_get($request,'max_students'),
                'created_at'=> date('Y-m-d H:i:s'),
                'creator_id'=> Auth::user()->id,
                'status'=> data_get($request,'status'),
                'type'=> 1,
                'is_online' =>data_get($request,'is_online'),
                'total_cycles'=> data_get($request,'total_cycles'),
                'type_fee'=> data_get($request,'type_fee'),
            ),'classes');
            foreach($arr_day AS $session){
                u::insertSimpleRow(array(
                    'class_id'=> $class_id,
                    'shift_id'=> data_get($request,'shift_id'),
                    'room_id'=> data_get($request,'room_id'),
                    'teacher_id'=> data_get($request,'teacher_id'),
                    'class_day'=> $session,
                    'status'=> 1,
                    'branch_id'=> data_get($request,'branch_id'),
                    'created_at'=> date('Y-m-d H:i:s'),
                    'creator_id'=> Auth::user()->id
                ),'sessions');
            }
            foreach($subjects AS $subject){
                u::insertSimpleRow(array(
                    'class_id'=> $class_id,
                    'subject_id'=> data_get($subject,'id'),
                    'session'=> data_get($subject,'session'),
                    'stt'=> data_get($subject,'stt'),
                    'created_at'=> date('Y-m-d H:i:s')
                ),'subject_has_class');
            }
            $i=0;
            foreach(data_get($data_sessions, 'dates') AS $row){
                $i++;
                u::insertSimpleRow(array(
                    'class_date'=> $row,
                    'class_id'=> $class_id,
                    'status'=> 1,
                    'created_at'=> date('Y-m-d H:i:s'),
                    'teacher_id'=> data_get($request,'teacher_id'),
                    'branch_id'=> data_get($request,'branch_id'),
                    'cm_id'=> data_get($request,'cm_id'),
                    'subject_stt' =>$i
                ),'schedules');
            }

            $arr_schedule = u::query("SELECT * FROM schedules WHERE status= 1 AND class_id= $class_id ORDER BY class_date");
            $arr_subject = u::query("SELECT * FROM subject_has_class WHERE class_id=$class_id ORDER BY stt");
            if(count($arr_subject) > 1){
                for($i=1;$i<= data_get($request,'total_cycles');$i++){
                    foreach($arr_subject AS $subject){
                        u::query("UPDATE schedules set subject_id = $subject->subject_id WHERE subject_id IS NULL AND status= 1 AND class_id= $class_id ORDER BY class_date LIMIT $subject->session");
                    }
                    $tmp_subject = 0;
                    $subject_stt = 0;
                    $class_stt = 0;
                    foreach($arr_schedule AS $row){
                        if($tmp_subject != $row->subject_id){
                            $tmp_subject = $row->subject_id;
                            $subject_stt = 0;
                        }
                        $subject_stt++;
                        $class_stt++;
                        u::updateSimpleRow(array('subject_stt'=>$subject_stt, 'class_stt'=>$class_stt), array('id'=>$row->id),'schedules');
                    }
                }
            }
        }
        $result = array(
            'status' => 1,
            'message' => $request->is_edit ? 'Cập nhật thông tin lớp học thành công' : 'Thêm mới lớp học thành công'
        );
        return response()->json($result);
    }

    public function infoConfig(Request $request, $class_id){
        $class_id = (int) $class_id;
        $class_info = u::first("SELECT cl.* FROM classes AS cl WHERE cl.id = $class_id");
        $session_info = u::first("SELECT s.shift_id, s.room_id FROM `sessions` AS s WHERE s.class_id = $class_id AND s.status=1 LIMIT 1");
        $schedule_num = u::first("SELECT count(id) AS total, MAX(IF(status = 1, class_date, NULL)) AS last_date FROM schedules WHERE class_id = $class_id");
        $subjects = u::query("SELECT s.*, sc.session, sc.stt FROM subject_has_class AS sc LEFT JOIN subjects AS s ON s.id=sc.subject_id WHERE sc.class_id = $class_id ORDER BY sc.stt");
        $arr_day = explode(',',data_get($class_info, 'class_day'));
        $data = [
            'is_edit' => 1,
            'code'=> data_get($class_info, 'code'),
            'title'=> data_get($class_info, 'cls_name'),
            'class_id' =>$class_id,
            'branch_id' => data_get($class_info, 'branch_id'),
            'product_id' => data_get($class_info, 'product_id'),
            'program_id'=> data_get($class_info, 'program_id'),
            'max_students' => data_get($class_info, 'max_students'),
            'type' => data_get($class_info, 'type'),
            'is_online' => data_get($class_info, 'is_online'),
            'status' => data_get($class_info, 'status'),
            'start_date' => data_get($class_info, 'cls_startdate'),
            'cm_id' => data_get($class_info, 'cm_id'),
            'ta_id' => data_get($class_info, 'ta_id'),
            'teacher_id' => data_get($class_info, 'teacher_id'),
            'shift_id' => data_get($session_info, 'shift_id'),
            'room_id' => data_get($session_info, 'room_id'),
            'total_cycles' => data_get($class_info, 'total_cycles'),
            'class_day' => [
                'day_2' => in_array(2,$arr_day) ? true : false,
                'day_3' => in_array(3,$arr_day) ? true : false,
                'day_4' => in_array(4,$arr_day) ? true : false,
                'day_5' => in_array(5,$arr_day) ? true : false,
                'day_6' => in_array(6,$arr_day) ? true : false,
                'day_7' => in_array(7,$arr_day) ? true : false,
                'day_8' => in_array(8,$arr_day) ? true : false,
            ],
            'session' => $schedule_num->total,
            // Ngày học buổi cuối (theo lịch thực tế, fallback ngày kết thúc lớp)
            'last_date' => data_get($schedule_num, 'last_date') ?: data_get($class_info, 'cls_enddate'),
            'subjects' => $subjects,
            'type_fee'=> data_get($class_info,'type_fee'),
        ];
        return response()->json($data);
    }

    public function listSessions(Request $request)
    {
        $class_id = isset($request->class_id) ? $request->class_id : 0;

        $pagination = (object)$request->pagination;
        $page = isset($pagination->cpage) ? (int) $pagination->cpage : 1;
        $limit = isset($pagination->limit) ? (int) $pagination->limit : 20;
        $offset = $page == 1 ? 0 : $limit * ($page-1);
        $limitation =  $limit > 0 ? " LIMIT $offset, $limit": "";
        $cond = " s.status = 1 AND s.class_id= $class_id";
        
        $order_by = " ORDER BY class_date ";

        $total = u::first("SELECT count(s.id) AS total FROM schedules AS s WHERE $cond");
        
        $list = u::query("SELECT s.class_date, sj.code AS subject_code, sj.name AS subject_name,  s.id,
                IF(class_date < CURRENT_DATE, 'Đã học', 'Sắp học') AS status_label
            FROM schedules AS s 
                LEFT JOIN subjects AS sj ON s.subject_id=sj.id
            WHERE $cond $order_by $limitation");
        $data = u::makingPagination($list, $total->total, $page, $limit);
        return response()->json($data);
    }

    public function updateSchedule(Request $request)
    {
        $id = (int) data_get($request, 'id');
        $class_date = data_get($request, 'class_date');
        $class_date = $class_date ? date('Y-m-d', strtotime($class_date)) : null;
        $schedule = $id ? u::first("SELECT id, class_id FROM schedules WHERE id = $id") : null;
        if (!$schedule || !$class_date) {
            return response()->json((object)['status' => 0, 'message' => 'Dữ liệu buổi học không hợp lệ']);
        }
        $class_id = (int) $schedule->class_id;

        // Chặn trùng ngày với buổi học khác của cùng lớp
        $duplicate = u::first("SELECT id FROM schedules WHERE class_id = $class_id AND status = 1 AND id <> $id AND class_date = '$class_date'");
        if ($duplicate) {
            return response()->json((object)['status' => 0, 'message' => 'Lớp đã có buổi học vào ngày ' . date('d/m/Y', strtotime($class_date))]);
        }

        // Trùng ngày nghỉ lễ của trung tâm: yêu cầu xác nhận trước khi lưu
        $class_info = u::first("SELECT branch_id, product_id FROM classes WHERE id = $class_id");
        $holidays = u::getPublicHolidays((int) data_get($class_info, 'branch_id'), (int) data_get($class_info, 'product_id'));
        if (!data_get($request, 'confirm_holiday')
            && u::checkInHolidayByTimestampBinarySearch(strtotime($class_date), u::stringToTimestampHolidays($holidays, 0, PHP_INT_MAX))) {
            return response()->json((object)[
                'status' => 2,
                'message' => 'Ngày ' . date('d/m/Y', strtotime($class_date)) . ' nằm trong lịch nghỉ lễ của trung tâm. Bạn vẫn muốn xếp buổi học vào ngày này?'
            ]);
        }

        u::updateSimpleRow(['class_date' => $class_date, 'updated_at' => date('Y-m-d H:i:s'), 'updator_id' => Auth::user()->id], ['id' => $id], 'schedules');

        // Đánh lại STT buổi + cập nhật ngày kết thúc lớp, ngày buổi thứ 8 của hợp đồng
        (new \App\Services\ClassScheduleSyncService())->syncClass($class_id, Auth::user()->id);
        u::updateAgreementsFirst8thSessionDateForClass($class_id);

        return response()->json((object)['status' => 1, 'message' => 'Cập nhật ngày học thành công']);
    }
}

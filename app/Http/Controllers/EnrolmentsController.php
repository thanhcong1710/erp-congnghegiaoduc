<?php

namespace App\Http\Controllers;

use App\Enums\SystemCode;
use App\User;
use App\Http\Controllers\Controller;
use App\Models\LogStudents;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EnrolmentsController extends Controller
{
    public function loadClasses(Request $request)
    {
        $data = [];
        $branch_id = (int)$request->branch_id;
        $product_id = (int)$request->product_id;
        $select_type = data_get($request, 'select_type');
        $cond = "";
        if($select_type == 1){
            $cond = " AND DATE(c.cls_enddate) >= CURDATE()";
        } elseif($select_type == 2){
            $cond = " AND DATE(c.cls_enddate)< CURDATE()";
        }
        $query = "SELECT id, 
            id AS item_id, 
            'program' AS item_type, 
            `name` AS `text`, 
            0 AS parent_id, 
            'fa fa-folder' AS icon, 
            0 AS status 
        FROM programs 
        WHERE id > 0 AND status = 1 AND product_id = $product_id
        UNION ALL
        SELECT CONCAT(999, c.id) AS id, 
            c.id AS item_id, 
            'class' AS item_type, 
            c.cls_name AS `text`, 
            c.program_id AS parent_id, 
             IF(c.cm_id > 0, 
                IF(c.status = 0, 'fa-regular fa-rectangle-xmark fa-fw', 'fa-solid fa-file-lines fa-fw'),
                    'fa-solid fa-user-xmark fa-fw') AS icon, 
            c.status 
        FROM classes AS c INNER JOIN programs AS p ON c.program_id = p.id
        WHERE c.status = 1 AND p.status = 1 AND c.branch_id =$branch_id AND p.product_id = $product_id $cond";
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
                    if ($cls && !empty(data_get($cls, 'children')) ) {
                        $data[] = $cls;
                    }
                }
            }
        }
        return response()->json($data);
    }

    public function getClassInfo(Request $request, $class_id){
        $class_id = (int)$class_id;
        $class_info = u::first("SELECT cl.id AS class_id, cl.cls_name, cl.cls_startdate, cl.cls_enddate,
                COALESCE((SELECT CONCAT(`name`, ' - ', hrm_id) FROM users WHERE id = cl.teacher_id), cl.teacher_name) AS teacher_name,
                (SELECT CONCAT(`name`, ' - ', hrm_id) FROM users WHERE id = cl.cm_id) AS cm_name,
                (SELECT CONCAT(`name`, ' - ', hrm_id) FROM users WHERE id = cl.ta_id) AS ta_name,
                cl.product_id, cl.shift_name,
                cl.max_students, cl.class_day, '' AS room_text, '' AS shift_text, '' AS class_day_text
            FROM classes AS cl WHERE id = $class_id");
        $rooms = u::query("SELECT DISTINCT r.name FROM `sessions` AS s LEFT JOIN rooms AS r ON r.id=s.room_id WHERE s.status=1 AND r.name IS NOT NULL AND s.class_id =".$class_id);
        $shifts = u::query("SELECT DISTINCT sh.name FROM `sessions` AS s LEFT JOIN shifts AS sh ON sh.id=s.shift_id WHERE s.status=1 AND sh.name IS NOT NULL AND s.class_id =".$class_id);

        $room_text = "";
        foreach($rooms AS $room){
            $room_text.= $room_text ? ", ".$room->name : $room->name;
        }
        $shift_text = "";
        foreach($shifts AS $shift){
            $shift_text.= $shift_text ? ", ".$shift->name : $shift->name;
        }
        $class_info->room_text = $room_text ?: ($shift_text ? '' : (string)data_get($class_info, 'shift_name'));
        $class_info->shift_text = $shift_text;
        $class_info->class_day_text = u::getClassDayText($class_info->class_day);
        $saleCond = "";
        $saleStaffIds = Auth::user()->getSaleAllowedStaffIds();
        if (!empty($saleStaffIds)) {
            $saleCond = " AND (c.ec_id IN ($saleStaffIds) OR c.ec_leader_id IN ($saleStaffIds) OR c.creator_id IN ($saleStaffIds)
                OR EXISTS (SELECT 1 FROM term_student_user tsu WHERE tsu.student_id = c.student_id AND (tsu.ec_id IN ($saleStaffIds) OR tsu.ec_leader_id IN ($saleStaffIds)))) ";
        }
        $students = u::query("SELECT c.code AS contract_code, c.id AS contract_id, s.name, s.lms_code,s.lms_id, c.type AS contract_type,
                c.enrolment_start_date, c.enrolment_last_date, c.summary_sessions, c.real_sessions, c.bonus_sessions,
                c.must_charge, c.total_charged, c.done_sessions,c.left_sessions, c.student_id, c.product_id,
                (SELECT name FROM tuition_fee WHERE id= c.tuition_fee_id) AS tuition_fee_name
            FROM contracts AS c LEFT JOIN students AS s ON c.student_id=s.id
            WHERE c.status!=7 AND c.class_id =$class_id $saleCond");
        $class_info->num_students = count($students);
        // $class_dates = u::query("SELECT class_date FROM schedules WHERE class_id = $class_id AND status=1 AND class_date >= CURRENT_DATE ORDER BY class_date");
        $class_dates = u::query("SELECT class_date FROM schedules WHERE class_id = $class_id AND status=1 ORDER BY class_date");

        $pre_schedules = u::query("SELECT s.class_date, s.subject_stt, sj.code FROM schedules AS s LEFT JOIN subjects AS sj ON sj.id=s.subject_id WHERE s.class_id = $class_id AND s.status=1 AND s.class_date < CURRENT_DATE ORDER BY s.class_date DESC LIMIT 3");
        $next_schedules = u::query("SELECT s.class_date, s.subject_stt, sj.code FROM schedules AS s LEFT JOIN subjects AS sj ON sj.id=s.subject_id WHERE s.class_id = $class_id AND s.status=1 AND s.class_date >= CURRENT_DATE ORDER BY s.class_date LIMIT 3");
        $reversed = array_reverse($pre_schedules);
        $data = [
            'class_info' =>$class_info,
            'students' => $students,
            'class_dates' => $class_dates,
            'pre_schedules'=>$reversed,
            'next_schedules'=>$next_schedules,
        ];
        return response()->json($data);
    }

    public function getStudentsAdd(Request $request){
        $class_id = (int)data_get($request, 'class_id');
        $class_info = u::first("SELECT id, branch_id, product_id,type FROM classes WHERE id=$class_id");
        $keyword = trim((string)data_get($request, 'keyword', ''));

        $pagination = (object)$request->pagination;
        $page = isset($pagination->cpage) ? (int) $pagination->cpage : 1;
        $limit = isset($pagination->limit) ? (int) $pagination->limit : 20;
        $offset = $page == 1 ? 0 : $limit * ($page-1);
        $limitation =  $limit > 0 ? " LIMIT $offset, $limit": "";

        $product_id = (int)data_get($class_info, 'product_id');
        $branch_id = (int)data_get($class_info, 'branch_id');
        // $cond = " c.status IN (3, 4, 5) AND c.type = ".(int)$class_info->type;
        $cond = " c.status IN ( 3, 4, 5) AND c.branch_id= $branch_id AND c.product_id = $product_id ";
        $saleStaffIds = Auth::user()->getSaleAllowedStaffIds();
        if (!empty($saleStaffIds)) {
            $cond .= " AND (c.ec_id IN ($saleStaffIds) OR c.ec_leader_id IN ($saleStaffIds) OR c.creator_id IN ($saleStaffIds)
                OR EXISTS (SELECT 1 FROM term_student_user tsu WHERE tsu.student_id = c.student_id AND (tsu.ec_id IN ($saleStaffIds) OR tsu.ec_leader_id IN ($saleStaffIds)))) ";
        }
        $cond.=" AND (SELECT count(id) FROM contracts WHERE student_id =c.student_id AND status=6 AND product_id = $product_id)= 0
            AND c.count_recharge = (SELECT min(count_recharge) FROM contracts WHERE student_id =c.student_id AND product_id = $product_id AND status IN (3,4,5))";

        if ($keyword !== '') {
            $kw = DB::getPdo()->quote('%' . addcslashes($keyword, '%_\\') . '%');
            $cond .= " AND (s.lms_code LIKE $kw OR s.name LIKE $kw OR c.code LIKE $kw";
            // Tìm theo SĐT phụ huynh (bỏ khoảng trắng, dấu chấm, gạch ngang khi gõ)
            $phone = preg_replace('/[^0-9+]/', '', $keyword);
            if (strlen($phone) >= 3) {
                $kp = DB::getPdo()->quote('%' . $phone . '%');
                $cond .= " OR s.gud_mobile1 LIKE $kp OR s.gud_mobile2 LIKE $kp
                    OR EXISTS (SELECT 1 FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id
                        WHERE cs.lms_id = s.id AND (cp.mobile_1 LIKE $kp OR cp.mobile_2 LIKE $kp))";
            }
            $cond .= ") ";
        }
        
        $order_by = " ORDER BY s.id DESC ";

        $total = u::first("SELECT count(s.id) AS total  FROM contracts AS c 
                LEFT JOIN students AS s ON s.id=c.student_id WHERE $cond");
        
        $list = u::query("SELECT c.id AS contract_id, c.code, s.name, s.lms_code, c.start_date, c.student_id AS student_id,
                (SELECT name FROM tuition_fee WHERE id =c.tuition_fee_id) AS tuition_fee_name,
                (SELECT CONCAT(`name`,' - ',hrm_id) FROM users WHERE id =c.ec_id) AS ec_name, '' AS class_date, c.type AS contract_type
            FROM contracts AS c 
                LEFT JOIN students AS s ON s.id=c.student_id
            WHERE $cond $order_by $limitation");
        $data = u::makingPagination($list, $total->total, $page, $limit);
        return response()->json($data);
    }

    public function addStudent(Request $request){
        $contracts = is_array($request->contracts) ? $request->contracts : [];
        $class_id = (int)$request->class_id;
        $class_info = u::getObject(array('id'=>$class_id), 'classes');
        $cm_id =data_get($class_info,'cm_id', null);
        $teacher_id =data_get($class_info,'teacher_id', null);
        $cm_leader = u::first("SELECT ul.id 
            FROM users AS u 
                LEFT JOIN users AS ul ON ul.id=u.manager_id
                LEFT JOIN role_has_user AS ru ON ru.user_id= ul.id 
                LEFT JOIN roles AS r ON r.id=ru.role_id 
            WHERE r.code = '".SystemCode::ROLE_CM_LEADER."' AND ul.status=1 AND u.id = ".(int)data_get($class_info, 'cm_id', 0)." LIMIT 1");
        $cm_leader_id = data_get($cm_leader,'id') ? data_get($cm_leader,'id') : $cm_id;
        $holidays = u::getPublicHolidays(data_get($request,'branch_id'), data_get($request,'product_id'));
        $arr_day = explode(",",data_get($class_info, 'class_day'));
        
        foreach($contracts AS $contract){
            $contract_id = (int)data_get($contract,'contract_id');
            $student_id = (int)data_get($contract,'student_id');
            $start_date = (string)data_get($contract,'class_date', '');
            if (!$contract_id || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
                continue;
            }
            $data_sessions = u::calculatorSessionsByNumberOfSessions($start_date, data_get($request,'session'), $holidays, $arr_day);
            u::updateSimpleRow(array(
                'cm_id' => $cm_id,
                'cm_leader_id' => $cm_leader_id,
                'program_id' => data_get($class_info,'program_id', null),
                'class_id' => data_get($class_info,'id', null),
                'class_id' => data_get($class_info,'id', null),
                'enrolment_start_date' => $start_date,
                'enrolment_last_date' => data_get($data_sessions, 'end_date') ? data_get($data_sessions, 'end_date') : $start_date,
                'status' => 6,
                'updated_at' => date('Y-m-d H:i:s'),
                'updator_id' => Auth::user()->id,
            ),array('id'=>$contract_id),'contracts');
            u::addLogContracts($contract_id);
            u::updateSimpleRow(array(
                'cm_id'=> $cm_id,
                'teacher_id'=>$teacher_id,
                'cm_leader_id' => $cm_leader_id,
                'updated_at' => date('Y-m-d H:i:s'),
                'updator_id' => Auth::user()->id
            ), array('student_id'=>$student_id), 'term_student_user');
            LogStudents::logAdd($student_id, 'Xếp vào lớp '.data_get($class_info,'cls_name').' - ngày bắt đầu: '. $start_date, Auth::user()->id);
            if($start_date < date('Y-m-d')){
                u::updateScheduleHasStudent($contract_id, $start_date);
            }
        }

        $result = array(
            'status' => 1,
            'message' => 'Thêm học sinh vào lớp thành công'
        );
        return response()->json($result);
    }

    public function withdraw(Request $request){
        $contract_id = (int)data_get($request,'contract_id');
        $contract_info =  u::getObject(['id'=>$contract_id], 'contracts');
        if (!$contract_info) {
            return response()->json(['status' => 0, 'message' => 'Hợp đồng không tồn tại']);
        }
        if($contract_info->left_sessions == 0){
            u::updateSimpleRow(array(
                'status' => 7,
                'type_withdraw' =>1,
                'action' => 'Withdraw học sinh do quá hạn số buổi học',
                'updated_at' => date('Y-m-d H:i:s'),
                'updator_id' => Auth::user()->id
            ), array('id'=>$contract_id),'contracts');
            u::addLogContracts($contract_id);
        } elseif($contract_info->type == 0){
            u::updateSimpleRow(array(
                'status' => 7,
                'type_withdraw' =>1,
                'action' => 'Withdraw học sinh học thử',
                'updated_at' => date('Y-m-d H:i:s'),
                'updator_id' => Auth::user()->id
            ), array('id'=>$contract_id),'contracts');
            u::addLogContracts($contract_id);
        }
        $result = array(
            'status' => 1,
            'message' => 'Withdraw học sinh ra khỏi lớp thành công'
        );
        return response()->json($result);
    }

    public function getContractJoin(Request $request){
        $student_id = (int)data_get($request,'student_id');
        $product_id = (int)data_get($request,'product_id');
        $contract_join = u::first("SELECT c.* ,(SELECT name FROM tuition_fee WHERE id=c.tuition_fee_id) AS tuition_fee_name  FROM contracts AS c WHERE c.student_id = $student_id 
            AND c.status!=7 AND (c.class_id IS NULL OR c.class_id=0) AND c.left_sessions > 0 AND c.product_id=$product_id");
        if($contract_join){
            $result = array(
                'status' => 1,
                'message' => 'ok',
                'join_contract' => $contract_join
            );
        }else {
            $result = array(
                'status' => 0,
                'message' => 'Không có hợp đồng nhập học nào hợp lệ'
            );
        }
        return response()->json($result);
    }

    public function contractJoin(Request $request){
        $student_id = (int)data_get($request,'student_id');
        $contract_id = (int)data_get($request,'contract_id');
        $class_id = (int)data_get($request,'class_id');
        $contract_withdraw = u::first("SELECT c.* FROM contracts AS c WHERE c.student_id = $student_id 
            AND c.status!=7 AND (c.class_id IS NOT NULL AND c.class_id!=0) AND c.left_sessions <= 0");
        if($contract_withdraw){
            u::updateSimpleRow(array(
                'status' => 7,
                'type_withdraw' =>1,
                'action' => 'Withdraw học sinh do quá hạn số buổi học',
                'updated_at' => date('Y-m-d H:i:s'),
                'updator_id' => Auth::user()->id
            ), array('id'=>data_get($contract_withdraw, 'id')),'contracts');
            u::addLogContracts(data_get($contract_withdraw, 'id'));

            $contractJoinInfo = u::getObject(array('id'=>$contract_id), 'contracts');
            $class_info = u::getObject(array('id'=>$class_id), 'classes');
            $cm_id =data_get($class_info,'cm_id', null);
            $cm_leader = u::first("SELECT ul.id 
                FROM users AS u 
                    LEFT JOIN users AS ul ON ul.id=u.manager_id
                    LEFT JOIN role_has_user AS ru ON ru.user_id= ul.id 
                    LEFT JOIN roles AS r ON r.id=ru.role_id 
                WHERE r.code = '".SystemCode::ROLE_CM_LEADER."' AND ul.status=1 AND u.id = ".(int)data_get($class_info, 'cm_id', 0)." LIMIT 1");
            $cm_leader_id = data_get($cm_leader,'id') ? data_get($cm_leader,'id') : $cm_id;
            $holidays = u::getPublicHolidays(data_get($class_info,'branch_id'), data_get($class_info,'product_id'));
            $reserved_dates = u::getReservedDates_transfer($contract_id);
            if (!empty($reserved_dates)) {
                $holidays = array_merge($holidays, $reserved_dates);
            }
            $arr_day = explode(",",data_get($class_info, 'class_day'));
            $join_date = date('Y-m-d', strtotime(data_get($contract_withdraw,'enrolment_last_date'))+24*3600);
            $data_sessions = u::calculatorSessionsByNumberOfSessions($join_date, data_get($contractJoinInfo,'summary_sessions'), $holidays, $arr_day);
            u::updateSimpleRow(array(
                'cm_id' => $cm_id,
                'cm_leader_id' => $cm_leader_id,
                'program_id' => data_get($class_info,'program_id', null),
                'class_id' => data_get($class_info,'id', null),
                'class_id' => data_get($class_info,'id', null),
                'enrolment_start_date' => data_get($data_sessions, 'start_date'),
                'enrolment_last_date' => data_get($data_sessions, 'end_date'),
                'status' => 6,
                'updated_at' => date('Y-m-d H:i:s'),
                'updator_id' => Auth::user()->id,
            ),array('id'=>$contract_id),'contracts');
            if(data_get($data_sessions,'start_date') < date('Y-m-d')){
                u::processDataContractsPast($contract_id, data_get($data_sessions,'start_date'));
            }
            u::addLogContracts($contract_id);
            LogStudents::logAdd($student_id, 'Nối phí cho học sinh trong lớp '.data_get($class_info,'cls_name').' - ngày bắt đầu gói mới: '.data_get($data_sessions, 'start_date'), Auth::user()->id);
        }

        $result = array(
            'status' => 1,
            'message' => 'Thực hiện nối phí thành công'
        );
        return response()->json($result);
    }
}

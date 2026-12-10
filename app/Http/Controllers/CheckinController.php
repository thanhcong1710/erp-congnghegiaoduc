<?php

namespace App\Http\Controllers;

use App\Enums\SystemCode;
use App\Models\LogParents;
use App\Providers\UtilityServiceProvider as u;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\LogStudents;
class CheckinController extends Controller
{
    public function list(Request $request)
    {
        $checkin_branch_id = isset($request->checkin_branch_id) ? $request->checkin_branch_id : [];
        $status = isset($request->status) ? $request->status : [];
        $keyword = isset($request->keyword) ? $request->keyword : '';
        $checkin_owner_id = isset($request->checkin_owner_id) ? $request->checkin_owner_id :  [];
        $source_id = isset($request->source_id) ? $request->source_id : [];
        $end_date = isset($request->end_date) ? $request->end_date : '';
        $start_date = isset($request->start_date) ? $request->start_date : '';

        $pagination = (object)$request->pagination;
        $page = isset($pagination->cpage) ? (int) $pagination->cpage : 1;
        $limit = isset($pagination->limit) ? (int) $pagination->limit : 20;
        $offset = $page == 1 ? 0 : $limit * ($page-1);
        $limitation =  $limit > 0 ? " LIMIT $offset, $limit": "";
        $cond = " s.status > 0 ";
        $cond .= " AND s.checkin_branch_id IN (" . Auth::user()->getBranchesHasUser().")";
        
        if (!empty($status)) {
            $cond .= " AND s.status IN (".implode(",",$status).")";
        }
        if (!empty($checkin_branch_id)) {
            $cond .= " AND s.checkin_branch_id IN (".implode(",",$checkin_branch_id).")";
        }
        if (!empty($checkin_owner_id)) {
            $cond .= " AND s.checkin_owner_id IN (".implode(",",$checkin_owner_id).")" ;
        }
        if (!empty($source_id)) {
            $cond .= " AND p.source_id IN (".implode(",",$source_id).")";
        }
        
        if ($keyword !== '') {
            $cond .= " AND (s.name LIKE '%$keyword%' OR p.name LIKE '%$keyword%' OR p.mobile_1 LIKE '%$keyword%' OR p.mobile_2 LIKE '%$keyword%') ";
        }
        if ($end_date !== '') {
            $cond .= " AND s.checkin_at < '$end_date 23:59:59'";
        }
        if ($start_date !== '') {
            $cond .= " AND s.checkin_at > '$start_date 00:00:00'";
        }
        
        $order_by = " ORDER BY s.id DESC ";

        $total = u::first("SELECT count(s.id) AS total FROM crm_students AS s  LEFT JOIN crm_parents AS p ON p.id =s.parent_id WHERE $cond");
        
        $list = u::query("SELECT s.id, s.name, s.gender, s.birthday, p.name AS parent_name, p.mobile_1, p.address, 
                (SELECT name FROM sources WHERE id = p.source_id) AS source_name,
                (SELECT name FROM branches WHERE id = c.checkin_branch_id) AS checkin_branch_name,
                (SELECT name FROM products WHERE id = c.type_product) AS checkin_product_name,
                (SELECT CONCAT(hrm_id, '-', name) FROM users WHERE id= c.checkin_owner_id) AS checkin_owner_name,
                c.checkin_at, c.status, c.checkined_note, c.id AS crm_student_checkin_id
            FROM crm_students AS s 
            LEFT JOIN crm_parents AS p ON p.id =s.parent_id
            LEFT JOIN crm_student_checkin AS c ON c.crm_student_id=s.id
            WHERE $cond $order_by $limitation");
        $data = u::makingPagination($list, $total->total, $page, $limit);
        return response()->json($data);
    }

    public function studentChecked(Request $request)
    {
        u::updateSimpleRow(array(
            'checkined_at' => date('Y-m-d H:i:s', strtotime($request->checkined_at)),
            'checkined_by' =>  Auth::user()->id,
            'checkined_note' => $request->note,
            'status' => 2
        ), array('id'=>$request->student_id), 'crm_students');
        u::updateSimpleRow(array(
           'checkined_at' => date('Y-m-d H:i:s', strtotime($request->checkined_at)),
           'checkined_note' => $request->note,
           'status' => 2,
           'updated_at' => date('Y-m-d H:i:s'),
           'updator_id' =>  Auth::user()->id,
        ), array('id'=>$request->crm_student_checkin_id),'crm_student_checkin');

        $result =(object)array(
            'status'=>1,
            'message'=>'Xác nhận checkin thành công'
        );
        return response()->json($result);
    }

    public function studentUpgrade(Request $request){
        $crm_student_info = u::first("SELECT * FROM crm_students WHERE id = $request->crm_student_id");
        $crm_parent_info = u::first("SELECT * FROM crm_parents WHERE id = ".(int)data_get($crm_student_info, 'parent_id'));
        if($crm_student_info && $crm_parent_info && !data_get($crm_student_info, 'lms_id')){
            if(data_get($crm_student_info,'status') != 2 || data_get($crm_student_info,'checkined_at') == null){
                u::updateSimpleRow(array(
                    'checkined_at' => date('Y-m-d H:i:s'),
                    'checkined_by' =>  Auth::user()->id,
                    // 'checkined_note' => $request->note,
                    'status' => 2
                ), array('id'=>$request->student_id), 'crm_students');
                u::updateSimpleRow(array(
                   'checkined_at' => date('Y-m-d H:i:s'),
                //    'checkined_note' => $request->note,
                   'status' => 2,
                   'updated_at' => date('Y-m-d H:i:s'),
                   'updator_id' =>  Auth::user()->id,
                ), array('id'=>$request->crm_student_checkin_id),'crm_student_checkin');
            }
            $arr_name = u::explodeName(data_get($crm_student_info, 'name'));
            $lms_student_id = u::insertSimpleRow(array(
                'lms_code' => '',
                'name' => data_get($crm_student_info, 'name'),
                'firstname' => data_get($arr_name, 'firstname'),
                'midname' => data_get($arr_name, 'midname'),
                'lastname' => data_get($arr_name, 'lastname'),
                'gender' => data_get($crm_student_info, 'gender'),
                'date_of_birth' => data_get($crm_student_info, 'birthday'),
                'birthday_year_only' => (int)data_get($crm_student_info, 'birthday_year_only'),
                'gud_mobile1' => data_get($crm_parent_info, 'mobile_1'),
                'gud_name1' => data_get($crm_parent_info, 'name'),
                'gud_email1' => data_get($crm_parent_info, 'email'),
                'address' =>  data_get($crm_parent_info, 'address'),
                'province_id' => data_get($crm_parent_info, 'province_id'),
                'district_id' => data_get($crm_parent_info, 'district_id'),
                'created_at' => date('Y-m-d H:i:s'),
                'creator_id' => Auth::user()->id,
                'note' => data_get($crm_student_info, 'note'),
                'branch_id' => data_get($crm_student_info, 'checkin_branch_id'),
                'gud_birth_day1' => data_get($crm_parent_info, 'birthday'),
                'gud_gender1' => data_get($crm_parent_info, 'gender'),
                'gud_job1' => data_get($crm_parent_info, 'job_id'),
                'status' => 1,
                'source_detail_id' => data_get($crm_parent_info, 'source_detail_id'),
                'source_id' => data_get($crm_parent_info, 'source_id'),
                'c2c_mobile' => data_get($crm_parent_info, 'c2c_mobile'),
                'avatar_url' => data_get($crm_student_info, 'gender') =='F' ?'/images/common/avatar-girl.svg' : '/images/common/avatar-boy.svg'
            ), 'students');

            $ceo_info = u::first("SELECT u.id FROM role_has_user AS ru 
                LEFT JOIN roles AS r ON r.id = ru.role_id
                LEFT JOIN users AS u ON u.id = ru.user_id
                LEFT JOIN branch_has_user AS b ON b.user_id = u.id
                WHERE u.status=1 AND r.code ='".SystemCode::ROLE_CEO_BRANCH."' AND b.branch_id=".data_get($crm_student_info, 'checkin_branch_id'));
            $ec_info = u::first("SELECT u.id, u.manager_id FROM users AS u WHERE u.status=1 AND u.id = ".(int)data_get($crm_student_info, 'checkin_owner_id'));
            u::insertSimpleRow(array(
                'student_id' => $lms_student_id,
                'ec_id' => data_get($ec_info, 'id'),
                'branch_id' => data_get($crm_student_info, 'checkin_branch_id'),
                'ceo_branch_id' => data_get($ceo_info, 'id'),
                'ec_leader_id' => data_get($ec_info, 'manager_id'),
                'created_at' => date('Y-m-d H:i:s'),
                'creator_id' => Auth::user()->id,
                'status' => 1
            ), 'term_student_user');

            u::updateSimpleRow(array('status'=>3, 'lms_id' =>$lms_student_id), array('id'=> data_get($crm_student_info, 'id')), 'crm_students');
            u::updateSimpleRow(array('status'=>3), array('crm_student_id'=> data_get($crm_student_info, 'id')), 'crm_student_checkin');

            $last_lms_code = str_pad((string)$lms_student_id, 6, '0', STR_PAD_LEFT);
            $lms_code = config('app.prefix_student_code').$last_lms_code;
            u::updateSimpleRow(array('lms_code'=>$lms_code), array('id'=>$lms_student_id), 'students');
            LogStudents::logAdd($lms_student_id, 'Chuyển lên danh sách học sinh chính thức', Auth::user()->id);
        }else{
            $lms_student_id = data_get($crm_student_info, 'lms_id');
            $ceo_info = u::first("SELECT u.id FROM role_has_user AS ru 
                LEFT JOIN roles AS r ON r.id = ru.role_id
                LEFT JOIN users AS u ON u.id = ru.user_id
                LEFT JOIN branch_has_user AS b ON b.user_id = u.id
                WHERE u.status=1 AND r.code ='".SystemCode::ROLE_CEO_BRANCH."' AND b.branch_id=".data_get($crm_student_info, 'checkin_branch_id'));
            $ec_info = u::first("SELECT u.id, u.manager_id FROM users AS u WHERE u.status=1 AND u.id = ".(int)data_get($crm_student_info, 'checkin_owner_id'));
            u::updateSimpleRow(array(
                'ec_id' => data_get($ec_info, 'id'),
                'branch_id' => data_get($crm_student_info, 'checkin_branch_id'),
                'ceo_branch_id' => data_get($ceo_info, 'id'),
                'ec_leader_id' => data_get($ec_info, 'manager_id'),
                'updated_at' => date('Y-m-d H:i:s'),
                'updator_id' => Auth::user()->id,
                'status' => 1
            ),array('student_id'=>$lms_student_id), 'term_student_user');

            u::updateSimpleRow(array('status'=>3, 'lms_id' =>$lms_student_id), array('id'=> data_get($crm_student_info, 'id')), 'crm_students');
            u::updateSimpleRow(array('status'=>3), array('crm_student_id'=> data_get($crm_student_info, 'id')), 'crm_student_checkin');
            LogStudents::logAdd($lms_student_id, 'Chuyển lên danh sách học sinh chính thức', Auth::user()->id);
        }
        $result =(object)array(
            'status'=>1,
            'message'=>'Chuyển học sinh từ checkin lên danh sách chính thức thành công',
            'data' => [
                'lms_student_id' => $lms_student_id ?? 0
            ]
        );
        return response()->json($result);
    }

    public function add(Request $request)
    {
        $parent = data_get($request, 'parent');
        $parentInfo = u::getObject(array('mobile_1'=>data_get($parent, 'mobile_1')), 'crm_parents');
        // Cơ sở của KH = cơ sở checkin của học sinh đầu tiên có chọn cơ sở
        $checkinBranch = 0;
        foreach ((array)data_get($request, 'students', []) as $st) {
            if ((int)data_get($st, 'checkin_branch_id')) { $checkinBranch = (int)data_get($st, 'checkin_branch_id'); break; }
        }
        $checkinBranch = (int)data_get($parent, 'branch_id') ?: $checkinBranch;
        if($parentInfo){
            $parent_id = data_get($parentInfo, 'id');
            if ($checkinBranch && !(int)data_get($parentInfo, 'branch_id')) {
                u::updateSimpleRow(array('branch_id' => $checkinBranch), array('id' => $parent_id), 'crm_parents');
            }
        }else {
            $parent_id = u::insertSimpleRow(array(
                'branch_id' => $checkinBranch ?: null,
                'name'=>data_get($parent, 'name'),
                'email'=>data_get($parent, 'email'),
                'mobile_1' => data_get($parent, 'mobile_1'),
                'mobile_2' => data_get($parent, 'mobile_2'),
                'address' => data_get($parent, 'address'),
                'province_id' => data_get($parent, 'province_id'),
                'district_id' => data_get($parent, 'district_id'),
                'gender' => data_get($parent, 'gender'),
                'birthday' => data_get($parent, 'birthday'),
                'job_id' => data_get($parent, 'job_id'),
                'source_id' => data_get($parent, 'source_id'),
                'source_detail_id' => data_get($parent, 'emsource_detail_idail'),
                'note' => data_get($parent, 'note'),
                'created_at' => date('Y-m-d H:i:s'),
                'creator_id' => Auth::user()->id,
                'last_assign_date' => date('Y-m-d H:i:s'),
                'owner_id'=>data_get($parent, 'owner_id') ? data_get($parent, 'owner_id') : Auth::user()->id,
                'status'=>data_get($parent, 'status') ? data_get($parent, 'status') : 1,
                'c2c_mobile'=>data_get($parent, 'c2c_mobile'),
                'is_lock'=>1,
            ), 'crm_parents');
            LogParents::logAdd($parent_id,'Khởi tạo khách hàng thủ công từ checkin',Auth::user()->id);
        }
        $students  = data_get($request, 'students', []);
        foreach($students AS $student){
            if (data_get($student, 'name')){
                $bd = u::parseBirthday(data_get($student, 'birthday'), data_get($student, 'birthday_year_only'));
                $crm_student_id = u::insertSimpleRow(array(
                    'parent_id'=>$parent_id,
                    'name'=>data_get($student, 'name'),
                    'gender' => data_get($student, 'gender'),
                    'birthday' => $bd['date'],
                    'birthday_year_only' => $bd['year_only'],
                    'school_level' => data_get($student, 'school_level'),
                    'school' => data_get($student, 'school'),
                    'note' => data_get($student, 'note'),
                    'created_at' => date('Y-m-d H:i:s'),
                    'creator_id' => Auth::user()->id,
                    'checkin_at'=> data_get($student, 'checkin_at') ? data_get($student, 'checkin_at') : date('Y-m-d H:i:s'),
                    'checkined_at'=> data_get($student, 'checkin_at') ? data_get($student, 'checkin_at') : date('Y-m-d H:i:s'),
                    'checkin_owner_id' => data_get($parent, 'owner_id') ,
                    'checkin_branch_id'=> data_get($student, 'checkin_branch_id'),
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updator_id' => Auth::user()->id,
                    'type_product'=>data_get($student, 'checkin_type_product'),
                    'status' => 1,
                ), 'crm_students');
                u::insertSimpleRow(array(
                    'crm_student_id' => $crm_student_id,
                    'checkin_at'=> data_get($student, 'checkin_at') ? data_get($student, 'checkin_at') : date('Y-m-d H:i:s'),
                    'checkin_owner_id' => data_get($parent, 'owner_id') ,
                    'checkin_branch_id'=> data_get($student, 'checkin_branch_id'),
                    'created_at' => date('Y-m-d H:i:s'),
                    'creator_id' => Auth::user()->id,
                    'type_product'=> data_get($student, 'checkin_type_product'),
                    'status' => 1, // 
                ), 'crm_student_checkin');
                $content = "Thêm mới học sinh từ checkin: ".data_get($student, 'name')." (ID: $crm_student_id)";
                LogParents::logAdd($request->parent_id,$content,Auth::user()->id);

                if(data_get($student, 'checkin_branch_id')){
                    $arr_name = u::explodeName(data_get($student, 'name'));
                    $lms_student_id = u::insertSimpleRow(array(
                        'lms_code' => '',
                        'name' => data_get($student, 'name'),
                        'firstname' => data_get($arr_name, 'firstname'),
                        'midname' => data_get($arr_name, 'midname'),
                        'lastname' => data_get($arr_name, 'lastname'),
                        'gender' => data_get($student, 'gender'),
                        'date_of_birth' => $bd['date'],
                        'birthday_year_only' => $bd['year_only'],
                        'gud_mobile1' => data_get($parent, 'mobile_1'),
                        'gud_name1' => data_get($parent, 'name'),
                        'gud_email1' => data_get($parent, 'email'),
                        'address' =>  data_get($parent, 'address'),
                        'province_id' => data_get($parent, 'province_id'),
                        'district_id' => data_get($parent, 'district_id'),
                        'created_at' => date('Y-m-d H:i:s'),
                        'creator_id' => Auth::user()->id,
                        'note' => data_get($student, 'note'),
                        'branch_id' => data_get($student, 'checkin_branch_id'),
                        'gud_birth_day1' => data_get($parent, 'birthday'),
                        'gud_gender1' => data_get($parent, 'gender'),
                        'gud_job1' => data_get($parent, 'job_id'),
                        'status' => 1,
                        'source_detail_id' => data_get($parent, 'source_detail_id'),
                        'source_id' => data_get($parent, 'source_id'),
                        'c2c_mobile' => data_get($parent, 'c2c_mobile'),
                        'avatar_url' => data_get($parent, 'gender') =='F' ?'/images/common/avatar-girl.svg' : '/images/common/avatar-boy.svg'
                    ), 'students');
    
                    $ceo_info = u::first("SELECT u.id FROM role_has_user AS ru 
                        LEFT JOIN roles AS r ON r.id = ru.role_id
                        LEFT JOIN users AS u ON u.id = ru.user_id
                        LEFT JOIN branch_has_user AS b ON b.user_id = u.id
                        WHERE u.status=1 AND r.code ='".SystemCode::ROLE_CEO_BRANCH."' AND b.branch_id=".data_get($student, 'checkin_branch_id'));
                    $ec_info = u::first("SELECT u.id, u.manager_id FROM users AS u WHERE u.status=1 AND u.id = ".(int)data_get($parent, 'owner_id'));
                    u::insertSimpleRow(array(
                        'student_id' => $lms_student_id,
                        'ec_id' => data_get($ec_info, 'id'),
                        'branch_id' => data_get($student, 'checkin_branch_id'),
                        'ceo_branch_id' => data_get($ceo_info, 'id'),
                        'ec_leader_id' => data_get($ec_info, 'manager_id'),
                        'created_at' => date('Y-m-d H:i:s'),
                        'creator_id' => Auth::user()->id,
                        'status' => 1
                    ), 'term_student_user');
    
                    u::updateSimpleRow(array('status'=>3, 'lms_id' =>$lms_student_id), array('id'=>$crm_student_id), 'crm_students');
                    u::updateSimpleRow(array('status'=>3), array('crm_student_id'=>$crm_student_id), 'crm_student_checkin');
    
                    $last_lms_code = str_pad((string)$lms_student_id, 6, '0', STR_PAD_LEFT);
                    $lms_code = config('app.prefix_student_code').$last_lms_code;
                    u::updateSimpleRow(array('lms_code'=>$lms_code), array('id'=>$lms_student_id), 'students');
                    LogStudents::logAdd($lms_student_id, 'Chuyển lên danh sách học sinh chính thức', Auth::user()->id);
                }
            }
        }
        $result =(object)array(
            'status'=>1,
            'message'=>'Thêm mới checkin thành công'
        );
        return response()->json($result);
    }
}

<?php

namespace App\Http\Controllers;

use App\User;
use App\Http\Controllers\Controller;
use App\Models\LogStudents;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChargesController extends Controller
{
    public function waitchargesList(Request $request)
    {
        $branch_id = isset($request->branch_id) ? $request->branch_id : [];
        $keyword = isset($request->keyword) ? $request->keyword : '';

        $pagination = (object)$request->pagination;
        $page = isset($pagination->cpage) ? (int) $pagination->cpage : 1;
        $limit = isset($pagination->limit) ? (int) $pagination->limit : 20;
        $offset = $page == 1 ? 0 : $limit * ($page-1);
        $limitation =  $limit > 0 ? " LIMIT $offset, $limit": "";
        $cond = " c.status > 0  AND c.must_charge > 0 AND c.debt_amount > 0 ";
        $cond .= " AND c.branch_id IN (" . Auth::user()->getBranchesHasUser().")";

        if (!empty($branch_id)) {
            $cond .= " AND c.branch_id IN (".implode(",",$branch_id).")";
        }
        
        if ($keyword !== '') {
            $cond .= " AND (s.lms_code LIKE '%$keyword%' OR s.name LIKE '%$keyword%' OR c.code LIKE '%$keyword%') ";
        }
        
        $order_by = " ORDER BY c.id DESC ";

        $total = u::first("SELECT count(c.id) AS total 
            FROM contracts AS c LEFT JOIN students AS s ON s.id=c.student_id WHERE $cond");
        
        $list = u::query("SELECT c.id AS contract_id, s.name, s.lms_code, 
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.ec_id) AS ec_name,
                (SELECT name FROM products WHERE id =c.product_id) AS product_name,
                c.code, (SELECT name FROM tuition_fee WHERE id=c.tuition_fee_id) AS tuition_fee_name,
                c.must_charge, c.debt_amount, c.status
            FROM contracts AS c 
                LEFT JOIN students AS s ON s.id=c.student_id
            WHERE $cond $order_by $limitation");
        $data = u::makingPagination($list, $total->total, $page, $limit);
        return response()->json($data);
    }

    // public function add(Request $request){
    //     $contract_info = u::getObject(array('id'=>$request->contract_id), 'contracts');
    //     u::insertSimpleRow(array(
    //         'contract_id' => data_get($request, 'contract_id'),
    //         'charge_amount' => data_get($request, 'amount'),
    //         'debt_amount' =>(int)data_get($contract_info, 'must_charge') - (int)data_get($contract_info, 'total_charged') - (int)data_get($request, 'amount'),
    //         'total_charged' => (int)data_get($contract_info, 'total_charged') + (int)data_get($request, 'amount'),
    //         'charge_date' => data_get($request, 'charge_date'),
    //         'method' =>  data_get($request, 'method'),
    //         'note' => data_get($request, 'note'),
    //         'meta_data' => json_encode($request->input()),
    //         'created_at' => date('Y-m-d H:i:s'),
    //         'creator_id' => Auth::user()->id,
    //         'status' => 0), 'tmp_payments');
    //     $result = array(
    //         'status' => 1,
    //         'message' => 'Thêm mới phiếu thu thành công.'
    //     );
    //     return response()->json($result);
    // }

    public function update(Request $request){
        $contract_info = u::getObject(array('id'=>$request->contract_id), 'contracts');
        u::updateSimpleRow(array(
            'contract_id' => data_get($request, 'contract_id'),
            'charge_amount' => data_get($request, 'amount'),
            'debt_amount' =>(int)data_get($contract_info, 'must_charge') - (int)data_get($contract_info, 'total_charged') - (int)data_get($request, 'amount'),
            'total_charged' => (int)data_get($contract_info, 'total_charged') + (int)data_get($request, 'amount'),
            'charge_date' => data_get($request, 'charge_date'),
            'method' =>  data_get($request, 'method'),
            'note' => data_get($request, 'note'),
            'meta_data' => json_encode($request->input()),
            'updated_at' => date('Y-m-d H:i:s'),
            'updator_id' => Auth::user()->id), array('id'=> data_get($request, 'id')), 'tmp_payments');
        $result = array(
            'status' => 1,
            'message' => 'Cập nhật phiếu thu thành công.'
        );
        return response()->json($result);
    }

    public function approve(Request $request){
        $role_ids = u::query("SELECT role_id FROM role_has_user WHERE user_id = " . Auth::user()->id . " AND role_id IN (" . \App\Services\ActiveRole::sqlIn(Auth::user()->id) . ")");
        $roles = array_map(function ($r) {
            return $r->role_id;
        }, $role_ids);
        $can_approve = in_array(999999, $roles) || in_array(686868, $roles) || in_array(1000002, $roles);
        if (!$can_approve) {
            return response()->json([
                'status' => 0,
                'message' => 'Bạn không có quyền duyệt phiếu thu. Chỉ Kế toán hoặc Ban Giám đốc mới được thực hiện thao tác này.'
            ], 403);
        }

        $tmp_payment = u::getObject(array('id'=>$request->id), 'tmp_payments');
        if (data_get($request, 'status') == 1){
            $contract_info = u::getObject(array('id'=>data_get($tmp_payment, 'contract_id')), 'contracts');
            u::insertSimpleRow(array(
                'contract_id' => data_get($contract_info, 'id'),
                'code' => data_get($tmp_payment, 'code'),
                'student_id' => data_get($contract_info, 'student_id'), 
                'branch_id' => data_get($contract_info, 'branch_id'), 
                'cm_id' => data_get($contract_info, 'cm_id'), 
                'ec_id' => data_get($contract_info, 'ec_id'), 
                'method' => data_get($tmp_payment, 'method'),
                'must_charge' => data_get($contract_info, 'must_charge'),
                'amount' => data_get($tmp_payment, 'charge_amount'),
                'total' => (int)data_get($contract_info, 'total_charged') + (int)data_get($tmp_payment, 'charge_amount'),
                'debt' => (int)data_get($contract_info, 'must_charge') - (int)data_get($contract_info, 'total_charged') - (int)data_get($tmp_payment, 'charge_amount'),
                'charge_date' => data_get($tmp_payment, 'charge_date'),
                'note' => data_get($tmp_payment, 'note'),
                'created_at'=>date('Y-m-d H:i:s'),
                'creator_id'=>data_get($tmp_payment, 'creator_id', Auth::user()->id),
            ), 'payments');

            $debt_amount = (int)data_get($contract_info, 'must_charge') - (int)data_get($contract_info, 'total_charged') - (int)data_get($tmp_payment, 'charge_amount');
            if($debt_amount <= 0){
                $availableSession = data_get($contract_info, 'total_sessions') - (int)data_get($contract_info, 'last_done_sessions') > 0 ? data_get($contract_info, 'total_sessions') - (int)data_get($contract_info, 'last_done_sessions') : 0;
                u::updateSimpleRow(array(
                    'status' => data_get($contract_info, 'status') > 3 ? data_get($contract_info, 'status') : 3,
                    'reservable_sessions' => floor(data_get($contract_info, 'init_tuition_fee_session')/config('app.num_session_of_reservable')),
                    'summary_sessions' => $availableSession, 
                    'left_sessions' => $availableSession - (int)data_get($contract_info, 'done_sessions'), 
                    'total_charged' => (int)data_get($contract_info, 'total_charged') + (int)data_get($tmp_payment, 'charge_amount'),
                    'init_total_charged' => (int)data_get($contract_info, 'total_charged') + (int)data_get($tmp_payment, 'charge_amount'),
                    'debt_amount' => 0,
                    'updated_at'=>date('Y-m-d H:i:s'),
                    'updator_id'=>Auth::user()->id,
                ), array('id'=>data_get($contract_info, 'id')), 'contracts');
                LogStudents::logAdd(data_get($contract_info, 'student_id'), 'Kế toán duyệt phiếu thu '.data_get($tmp_payment, 'code').' (Thu đủ phí) cho hợp đồng - '.data_get($contract_info, 'code'), Auth::user()->id);
                self::processC2C(data_get($contract_info, 'student_id'), data_get($contract_info, 'init_tuition_fee_id'), data_get($contract_info, 'id'));
            }else{
                $availableSession = (int)data_get($contract_info, 'init_tuition_fee_session') && (int)data_get($contract_info, 'must_charge') ? 
                    round(((int)data_get($contract_info, 'total_charged') + (int)data_get($tmp_payment, 'charge_amount')) / ((int)data_get($contract_info, 'must_charge')/(int)data_get($contract_info, 'init_tuition_fee_session'))) : 0; 
                $availableSession = $availableSession - (int)data_get($contract_info, 'last_done_sessions') > 0 ? $availableSession - (int)data_get($contract_info, 'last_done_sessions') : 0;
                u::updateSimpleRow(array(
                    'status' => u::contractStatusByCharged(
                        (int)data_get($contract_info, 'must_charge'),
                        (int)data_get($contract_info, 'total_charged') + (int)data_get($tmp_payment, 'charge_amount'),
                        (int)data_get($contract_info, 'status')
                    ),
                    'total_charged' => (int)data_get($contract_info, 'total_charged') + (int)data_get($tmp_payment, 'charge_amount'),
                    'init_total_charged' => (int)data_get($contract_info, 'total_charged') + (int)data_get($tmp_payment, 'charge_amount'),
                    'debt_amount' => $debt_amount,
                    'summary_sessions' => $availableSession, 
                    'left_sessions' => $availableSession - (int)data_get($contract_info, 'done_sessions'), 
                    'updated_at'=>date('Y-m-d H:i:s'),
                    'updator_id'=>Auth::user()->id,
                ), array('id'=>data_get($contract_info, 'id')), 'contracts');
                LogStudents::logAdd(data_get($contract_info, 'student_id'), 'Kế toán duyệt phiếu thu '.data_get($tmp_payment, 'code').' ('.u::formatCurrency(data_get($tmp_payment, 'charge_amount')).') cho hợp đồng - '.data_get($contract_info, 'code'), Auth::user()->id);
            }
            
            u::addLogContracts(data_get($contract_info, 'id'));
            u::updateSimpleRow(array(
                'status' => 1,
                'approver_id' => Auth::user()->id,
                'approved_at' => date('Y-m-d H:i:s'),
            ), array('id'=>data_get($tmp_payment, 'id')), 'tmp_payments');
            $result = array(
                'status' => 1,
                'message' => 'Duyệt phiếu thu thành công.'
            );
        }else {
            u::updateSimpleRow(array(
                'status' => 2,
                'note' => data_get($request, 'reject_reason') ? data_get($tmp_payment, 'note') . ' [Từ chối: ' . data_get($request, 'reject_reason') . ']' : data_get($tmp_payment, 'note'),
                'approver_id' => Auth::user()->id,
                'approved_at' => date('Y-m-d H:i:s'),
            ), array('id'=>data_get($request, 'id')), 'tmp_payments');
            $result = array(
                'status' => 1,
                'message' => 'Từ chối duyệt phiếu thu thành công.'
            );
        }
        
        return response()->json($result);
    }

    public function list(Request $request)
    {
        $branch_id = isset($request->branch_id) ? $request->branch_id : [];
        $keyword = isset($request->keyword) ? $request->keyword : '';
        $end_date = isset($request->end_date) ? $request->end_date : '';
        $start_date = isset($request->start_date) ? $request->start_date : '';

        $pagination = (object)$request->pagination;
        $page = isset($pagination->cpage) ? (int) $pagination->cpage : 1;
        $limit = isset($pagination->limit) ? (int) $pagination->limit : 20;
        $offset = $page == 1 ? 0 : $limit * ($page-1);
        $limitation =  $limit > 0 ? " LIMIT $offset, $limit": "";
        $cond = " c.branch_id IN (" . Auth::user()->getBranchesHasUser().")";

        if (!empty($branch_id)) {
            $cond .= " AND c.branch_id IN (".implode(",",$branch_id).")";
        }
        
        if ($keyword !== '') {
            $cond .= " AND (s.lms_code LIKE '%$keyword%' OR s.name LIKE '%$keyword%' OR c.code LIKE '%$keyword%') ";
        }
        if ($end_date !== '') {
            $cond .= " AND p.charge_date <= '$end_date'";
        }
        if ($start_date !== '') {
            $cond .= " AND p.charge_date >= '$start_date'";
        }
        
        $order_by = " ORDER BY p.id DESC ";

        $total = u::first("SELECT count(p.id) AS total 
                FROM payments AS p
                    LEFT JOIN contracts AS c ON c.id=p.contract_id 
                    LEFT JOIN students AS s ON s.id=c.student_id WHERE $cond");
        
        $list = u::query("SELECT c.id AS contract_id, s.name, s.lms_code, p.id,
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= p.creator_id) AS creator_name,
                (SELECT name FROM products WHERE id =c.product_id) AS product_name,
                c.code, (SELECT name FROM tuition_fee WHERE id=c.tuition_fee_id) AS tuition_fee_name,
                p.amount, p.must_charge, p.total, p.debt,p.charge_date, p.created_at
            FROM payments AS p
                LEFT JOIN contracts AS c ON c.id=p.contract_id
                LEFT JOIN students AS s ON s.id=c.student_id
            WHERE $cond $order_by $limitation");
        $data = u::makingPagination($list, $total->total, $page, $limit);
        return response()->json($data);
    }

    public static function processC2C($stuent_id, $tuition_fee_id, $contract_id){
        $stuent_info = u::first("SELECT source_id, source_detail_id, c2c_mobile, gud_mobile1 FROM students WHERE id=$stuent_id");
        if (data_get($stuent_info,'source_id')==3 && data_get($stuent_info,'source_detail_id')){
            $source_detail = u::first("SELECT campaign_id FROM source_detail WHERE id =".data_get($stuent_info,'source_detail_id'));
            $c2c_campaign = u::first("SELECT * FROM c2c_campaigns WHERE id=".data_get($source_detail,'campaign_id'));
            if(data_get($c2c_campaign, 'status')==1 && in_array($tuition_fee_id, explode(',', data_get($c2c_campaign, 'list_tuition_fee')))
                && data_get($c2c_campaign, 'start_date') <= date('Y-m-d')&& data_get($c2c_campaign, 'end_date') >= date('Y-m-d')){
                $meta_data = json_decode(data_get($c2c_campaign,'meta_data'));
                $voucher_amount = 0;
                $voucher_bonus_session =0;
                $voucher_ref_amount = 0;
                $voucher_ref_bonus_session = 0;
                foreach ($meta_data AS $row){
                    if($tuition_fee_id == data_get($row, 'tuition_fee.id')){
                        $voucher_amount = data_get($row, 'amount');
                        $voucher_bonus_session = data_get($row, 'bonus_session');
                        $voucher_ref_amount = data_get($row, 'ref_amount');
                        $voucher_ref_bonus_session = data_get($row, 'ref_bonus_session');
                    }
                }
                if($voucher_amount || $voucher_bonus_session) {
                    $voucher_code = u::generateRandomAlphanumeric(6);
                    $check_exit = u::first("SELECT id FROM coupons WHERE code='$voucher_code'");
                    while(!empty($check_exit)){
                        $voucher_code = u::generateRandomAlphanumeric(6);
                        $check_exit = u::first("SELECT id FROM coupons WHERE code='$voucher_code'");
                    }
                    u::insertSimpleRow(array(
                        'code' => $voucher_code,
                        'coupon_amount'=> $voucher_amount,
                        'coupon_session'=> $voucher_bonus_session,
                        'start_date'=> date('Y-m-d'),
                        'end_date'=> date('Y-m-d', strtotime('+1 year')),
                        'status' => 1,
                        'created_at'=>date('Y-m-d H:i:s'),
                        'creator_id'=>Auth::user()->id,
                        'campaign_id'=> data_get($c2c_campaign, 'id'),
                        'source_id' => 3,
                        'c2c_mobile' => data_get($stuent_info, 'c2c_mobile'),
                        'c2c_contract_id' => $contract_id
                    ), 'coupons');
                }
                if($voucher_ref_amount || $voucher_ref_bonus_session) {
                    $voucher_code = u::generateRandomAlphanumeric(6);
                    $check_exit = u::first("SELECT id FROM coupons WHERE code='$voucher_code'");
                    while(!empty($check_exit)){
                        $voucher_code = u::generateRandomAlphanumeric(6);
                        $check_exit = u::first("SELECT id FROM coupons WHERE code='$voucher_code'");
                    }
                    u::insertSimpleRow(array(
                        'code' => $voucher_code,
                        'coupon_amount'=> $voucher_amount,
                        'coupon_session'=> $voucher_bonus_session,
                        'start_date'=> date('Y-m-d'),
                        'end_date'=> date('Y-m-d', strtotime('+1 year')),
                        'status' => 1,
                        'created_at'=>date('Y-m-d H:i:s'),
                        'creator_id'=>Auth::user()->id,
                        'campaign_id'=> data_get($c2c_campaign, 'id'),
                        'source_id' => 3,
                        'c2c_mobile' => data_get($stuent_info, 'gud_mobile1'),
                        'c2c_contract_id' => $contract_id
                    ), 'coupons');
                }
            }
        }
        return "ok";
    }

    public function waitchargeApproveList(Request $request)
    {
        $branch_id = isset($request->branch_id) ? $request->branch_id : [];
        $keyword = isset($request->keyword) ? $request->keyword : '';
        $status = isset($request->status) ? $request->status : '';
        $start_date = isset($request->start_date) ? $request->start_date : '';
        $end_date = isset($request->end_date) ? $request->end_date : '';

        $pagination = (object)$request->pagination;
        $page = isset($pagination->cpage) ? (int) $pagination->cpage : 1;
        $limit = isset($pagination->limit) ? (int) $pagination->limit : 20;
        $offset = $page == 1 ? 0 : $limit * ($page-1);
        $limitation =  $limit > 0 ? " LIMIT $offset, $limit": "";
        $cond = " c.branch_id IN (" . Auth::user()->getBranchesHasUser().")";

        if (!empty($branch_id)) {
            $cond .= " AND c.branch_id IN (".implode(",",$branch_id).")";
        }

        if ($status !== '' && $status !== null) {
            $cond .= " AND tp.status = " . (int)$status;
        }

        if ($start_date !== '') {
            $cond .= " AND tp.charge_date >= '$start_date'";
        }
        if ($end_date !== '') {
            $cond .= " AND tp.charge_date <= '$end_date'";
        }
        
        if ($keyword !== '') {
            $cond .= " AND (s.lms_code LIKE '%$keyword%' OR s.name LIKE '%$keyword%' OR c.code LIKE '%$keyword%' OR tp.code LIKE '%$keyword%' OR s.gud_mobile1 LIKE '%$keyword%') ";
        }

        $role_ids = u::query("SELECT role_id FROM role_has_user WHERE user_id = " . Auth::user()->id . " AND role_id IN (" . \App\Services\ActiveRole::sqlIn(Auth::user()->id) . ")");
        $roles = array_map(function ($r) {
            return $r->role_id;
        }, $role_ids);
        if (in_array(68, $roles) || in_array(69, $roles)) {
            $staff_ids = Auth::user()->getStaffHasUser();
            $my_id = Auth::user()->id;
            $cond .= " AND (c.ec_id IN ($staff_ids) OR tp.creator_id IN ($staff_ids) OR tp.creator_id = $my_id)";
        }
        
        $order_by = " ORDER BY tp.id DESC ";

        $total = u::first("SELECT count(tp.id) AS total 
            FROM tmp_payments AS tp 
                LEFT JOIN contracts AS c ON c.id = tp.contract_id
                LEFT JOIN students AS s ON s.id=c.student_id WHERE $cond");
        
        $list = u::query("SELECT tp.id, tp.code AS receipt_code, tp.code, tp.charge_amount, tp.charge_date, tp.method, tp.note, tp.status, tp.created_at, tp.approved_at,
                c.id AS contract_id, c.code AS contract_code,
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.ec_id) AS ec_name,
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.ec_leader_id) AS ec_leader_name,
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= tp.creator_id) AS creator_name,
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= tp.approver_id) AS approver_name,
                (SELECT name FROM products WHERE id =c.product_id) AS product_name,
                (SELECT name FROM tuition_fee WHERE id=c.init_tuition_fee_id) AS tuition_fee_name,
                (SELECT name FROM branches WHERE id=c.branch_id) AS branch_name,
                s.name, s.lms_code
            FROM tmp_payments AS tp 
                 LEFT JOIN contracts AS c ON c.id = tp.contract_id
                LEFT JOIN students AS s ON s.id=c.student_id
            WHERE $cond $order_by $limitation");
        $data = u::makingPagination($list, $total->total, $page, $limit);
        return response()->json($data);
    }

    public function getWaitchargeApproveInfo(Request $request, $id){
        $paymentInfo = u::getObject(array('id'=>$id), 'tmp_payments');
        $contractInfo = u::first("SELECT c.*,c.id AS contract_id, s.name, s.lms_code, s.gud_name1, s.gud_mobile1, s.address, s.gud_email1,
            (SELECT name FROM branches WHERE id =c.branch_id) AS branch_name,
            (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.ec_id) AS ec_name,
            (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.cm_id) AS cm_name,
            (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.ec_leader_id) AS ec_leader_name,
            (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.ceo_branch_id) AS ceo_branch_name,
            (SELECT name FROM products WHERE id =c.product_id) AS product_name,
            (SELECT name FROM tuition_fee WHERE id=c.tuition_fee_id) AS tuition_fee_name,
            (SELECT name FROM discount_codes WHERE id=c.discount_code_id) AS discount_code_name,
            (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.creator_id) AS creator_name,
            (SELECT title FROM b2b_campaigns WHERE id= c.b2b_campaign_id) AS b2b_campaign_title,
            c.b2b_campaign_id,c.b2b_amount, c.b2b_bonus_session
        FROM contracts AS c 
            LEFT JOIN students AS s ON s.id=c.student_id WHERE c.id=".data_get($paymentInfo, 'contract_id', 0));

        $role_ids = u::query("SELECT role_id FROM role_has_user WHERE user_id = " . Auth::user()->id . " AND role_id IN (" . \App\Services\ActiveRole::sqlIn(Auth::user()->id) . ")");
        $roles = array_map(function ($r) {
            return $r->role_id;
        }, $role_ids);
        $can_approve = in_array(999999, $roles) || in_array(686868, $roles) || in_array(1000002, $roles);

        return response()->json([
            'payment_info' => $paymentInfo,
            'contract_info' => $contractInfo,
            'can_approve' => $can_approve
        ]);
    }

    public function printWaitcharge(Request $request, $id){
        $id = (int)$id;
        // 1. Tìm phiếu thu trong tmp_payments
        $data = u::first("SELECT '' AS text_1, c.id AS contract_id, c.code AS contract_code, c.debt_amount, tp.charge_amount, tp.method,
            s.gud_name1, s.address, s.name, tp.charge_date, tp.code AS receipt_code,
            (SELECT number_of_months FROM tuition_fee WHERE id = COALESCE(c.tuition_fee_id, c.init_tuition_fee_id)) AS number_of_months,
            (SELECT name FROM products WHERE id=c.product_id) AS product_name, tp.note,
            '' AS text_2, '' AS text_amount, '' AS text_amount_words, '' AS text_3, '' AS text_debt_amount
          FROM tmp_payments AS tp
            LEFT JOIN contracts AS c ON tp.contract_id=c.id
            LEFT JOIN students AS s ON c.student_id = s.id
          WHERE tp.id = $id");

        // 2. Nếu không tìm thấy trong tmp_payments, tìm trong payments (khoản đã thu)
        if (!$data) {
            $data = u::first("SELECT '' AS text_1, c.id AS contract_id, c.code AS contract_code, c.debt_amount, p.amount AS charge_amount, p.method,
                s.gud_name1, s.address, s.name, p.charge_date, p.code AS receipt_code,
                (SELECT number_of_months FROM tuition_fee WHERE id = COALESCE(c.tuition_fee_id, c.init_tuition_fee_id)) AS number_of_months,
                (SELECT name FROM products WHERE id=c.product_id) AS product_name, p.note,
                '' AS text_2, '' AS text_amount, '' AS text_amount_words, '' AS text_3, '' AS text_debt_amount
              FROM payments AS p
                LEFT JOIN contracts AS c ON p.contract_id=c.id
                LEFT JOIN students AS s ON c.student_id = s.id
              WHERE p.id = $id");
        }

        if (!$data) {
            return response()->json([
                'status' => 0,
                'message' => 'Không tìm thấy thông tin phiếu thu hoặc khoản thanh toán.'
            ], 404);
        }

        $charge_date = !empty($data->charge_date) ? $data->charge_date : date('Y-m-d');
        $data->text_1 = "Ngày " . date('d', strtotime($charge_date)) . " tháng " . date('m', strtotime($charge_date)) . " năm " . date('Y', strtotime($charge_date));
        
        $materials = [];
        if (!empty($data->contract_id)) {
            $materials = u::query("SELECT m.name AS material_name, cm.quantity, cm.final_price 
                FROM contract_materials AS cm 
                JOIN materials AS m ON m.id = cm.material_id 
                WHERE cm.contract_id = " . (int)$data->contract_id);
        }
        $matText = "";
        if (!empty($materials)) {
            $names = array_map(function($m) { return $m->material_name; }, $materials);
            $matText = " kèm học liệu (" . implode(", ", $names) . ")";
        }
        $data->text_2 = "Thanh toán học phí khóa học " . ($data->product_name ?? '') . " " . ($data->number_of_months ?? '') . " tháng cho học viên " . ($data->name ?? '') . $matText;
        $data->materials = $materials;
        $data->text_debt_amount = number_format((int)$data->debt_amount, 0, '', '.');
        $data->text_amount = number_format((int)$data->charge_amount, 0, '', '.');
        $words = trim(u::convert_number_to_words((int)$data->charge_amount));
        $data->text_amount_words = preg_match('/đồng$/u', $words) ? $words : $words . " đồng";
        $data->text_3 = $data->method == 0 ? "Tiền mặt" : ($data->method == 2 ? "Quẹt thẻ tín dụng" : "Chuyển khoản");
        // Mẫu phiếu thu STEMKey: đầu trang theo cơ sở, CCCD người nộp, ưu đãi của hợp đồng
        $contract = !empty($data->contract_id) ? DB::table('contracts')->where('id', (int)$data->contract_id)->first() : null;
        $student = $contract ? DB::table('students')->where('id', (int)$contract->student_id)->first(['gud_card1', 'gud_mobile1']) : null;
        $data->gud_card1 = data_get($student, 'gud_card1', '');
        $data->gud_mobile1 = data_get($student, 'gud_mobile1', '');
        $data->discounts = \App\Services\PrintInfo::discountLines($contract);
        $data->reason = trim("Đóng học phí chương trình " . ($data->product_name ?? '') . ((int)$data->number_of_months > 0 ? " " . (int)$data->number_of_months . " tháng" : "")
            . " cho học viên " . ($data->name ?? '') . ($matText ? $matText : ''));
        $data->day = date('d', strtotime($charge_date));
        $data->month = date('m', strtotime($charge_date));
        $data->year = date('Y', strtotime($charge_date));
        $data->print_info = \App\Services\PrintInfo::branch(data_get($contract, 'branch_id'));
        return response()->json([
            'payment_info' => $data,
        ]);
    }

    public function add(Request $request){
        $contract_info = u::getObject(array('id'=>$request->contract_id), 'contracts');
        if (!$contract_info) {
            return response()->json(['status' => 0, 'message' => 'Hợp đồng không tồn tại.'], 404);
        }

        $amount = (int)data_get($request, 'amount');
        if ($amount <= 0) {
            return response()->json(['status' => 0, 'message' => 'Số tiền thu phải lớn hơn 0.'], 422);
        }

        $tmp_id = u::insertSimpleRow(array(
            'contract_id' => data_get($contract_info, 'id'),
            'charge_amount' => $amount,
            'debt_amount' => (int)data_get($contract_info, 'must_charge') - (int)data_get($contract_info, 'total_charged') - $amount,
            'total_charged' => (int)data_get($contract_info, 'total_charged') + $amount,
            'charge_date' => data_get($request, 'charge_date', date('Y-m-d')),
            'method' =>  data_get($request, 'method', 0),
            'note' => data_get($request, 'note'),
            'meta_data' => json_encode($request->input()),
            'created_at' => date('Y-m-d H:i:s'),
            'creator_id' => Auth::user()->id,
            'status' => 0, // Chờ kế toán duyệt
        ), 'tmp_payments');

        $receipt_code = 'PT' . str_pad($tmp_id, 6, '0', STR_PAD_LEFT);
        u::updateSimpleRow(['code' => $receipt_code], ['id' => $tmp_id], 'tmp_payments');

        LogStudents::logAdd(
            data_get($contract_info, 'student_id'),
            'Lên phiếu thu ' . $receipt_code . ' số tiền ' . u::formatCurrency($amount) . ' cho hợp đồng ' . data_get($contract_info, 'code') . ' (Chờ Kế toán duyệt)',
            Auth::user()->id
        );

        $result = array(
            'status' => 1,
            'message' => "Tạo phiếu thu {$receipt_code} thành công. Phiếu thu đã được chuyển sang Kế toán chờ check duyệt.",
            'receipt_code' => $receipt_code,
            'receipt_id' => $tmp_id,
        );
        return response()->json($result);
    }
}

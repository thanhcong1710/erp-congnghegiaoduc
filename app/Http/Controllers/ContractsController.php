<?php

namespace App\Http\Controllers;

use App\User;
use App\Http\Controllers\Controller;
use App\Models\LogStudents;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContractsController extends Controller
{
    private static function hasParentContractCol()
    {
        static $has = null;
        if ($has === null) {
            $has = \Illuminate\Support\Facades\Schema::hasColumn('contracts', 'parent_contract_id');
        }
        return $has;
    }

    public function loadTuitionFee(Request $request)
    {
        $product_id = $request->product_id;
        $branch_id = $request->branch_id;
        $type_contract = $request->type_contract;
        $data = u::query("SELECT t.name, t.id, t.price, t.receivable,t.session,t.number_of_months
            FROM tuition_fee AS t 
            WHERE t.status=1 AND t.available_date <= CURRENT_DATE AND expired_date >= CURRENT_DATE AND type_contract = $type_contract
            AND t.product_id = $product_id AND ( t.branch_id LIKE '$branch_id,%' OR t.branch_id LIKE '%,$branch_id,%' OR t.branch_id LIKE '%,$branch_id' OR t.branch_id = '$branch_id' )
            ORDER BY t.number_of_months DESC");
        return response()->json($data);
    }
    
    public function loadDiscountCode(Request $request)
    {
        $tuition_fee_id = $request->tuition_fee_id;
        $data = u::query("SELECT d.name, d.id, d.percent, d.discount,d.bonus_sessions
            FROM discount_codes AS d 
            WHERE d.status=1 AND d.start_date <= CURRENT_DATE AND d.end_date >= CURRENT_DATE 
            AND ( d.fee_ids LIKE '$tuition_fee_id,%' OR d.fee_ids LIKE '%,$tuition_fee_id,%' OR d.fee_ids LIKE '%,$tuition_fee_id' OR d.fee_ids = '$tuition_fee_id' ) 
            ORDER BY d.name DESC");
        return response()->json($data);
    }

    public function loadMaterials(Request $request)
    {
        $product_id = (int) $request->product_id;
        $package_months = (int) $request->package_months;
        $cond = " status = 1 ";
        if (!empty($product_id)) {
            $cond .= " AND product_id = $product_id ";
        }
        if (!empty($package_months)) {
            $cond .= " AND (package_months = $package_months OR package_months IS NULL) ";
        }
        // Mục "Tiền sách (tự điền)" dùng chung mọi khoá học, luôn hiển thị cuối danh sách
        $data = u::query("SELECT * FROM materials WHERE ($cond) OR (status = 1 AND code = 'BK_CUSTOM')
            ORDER BY (code = 'BK_CUSTOM') ASC, package_months ASC, id ASC");
        return response()->json($data);
    }

    public function checkCoupon(Request $request){
        $coupon_code = $request->coupon_code;
        $data = u::first("SELECT c.id, c.status, c.end_date, c.start_date, c.coupon_amount,c.coupon_session, c.type, c.quota, c.branch_id, c.coupon_percent, c.limit
            FROM coupons AS c 
            WHERE c.code='$coupon_code' AND c.status!=0 ");
        if($data){
            $message = "";
            if($data->status == 2){
                $message = "Mã voucher đã được sử dụng";
            }elseif($data->end_date < date('Y-m-d')){
                $message = "Mã voucher đã hết hạn";
            }elseif($data->start_date > date('Y-m-d')){
                $message = "Mã voucher chỉ được kích hoạt từ ngày ".$data->start_date;
            }
            if($message){
                $result = array(
                    'status' => 0,
                    'message' => $message
                );
            }else{
                if($data->type == 1){
                    $result = array(
                        'status' => 1,
                        'message' => 'ok',
                        'data'=>$data
                    );
                }elseif($data->type == 2) {
                    $student_info = u::first("SELECT branch_id FROM term_student_user WHERE student_id=".data_get($request, 'student_id')." AND status = 1");
                    if ($data->branch_id){
                        $branch_ids = explode(',', $data->branch_id);
                        if(!in_array($student_info->branch_id, $branch_ids)){
                            $result = array(
                                'status' => 0,
                                'message' => 'Mã voucher không áp dụng cho trung tâm này'
                            );
                            return response()->json($result);
                        }
                    }
                    $count_used = u::first("SELECT count(id) AS total FROM contracts WHERE student_id=".data_get($request, 'student_id')." AND coupon_code='$coupon_code'");
                    if($data->limit <= $count_used->total){
                        $result = array(
                            'status' => 0,
                            'message' => "Mỗi học sinh chỉ được sử dụng ".$data->limit." lần. Học sinh này đã sử dụng hết vui lòng kiểm tra lại."
                        );
                        return response()->json($result);
                    }
                    $count_total_used = u::first("SELECT count(id) AS total FROM contracts WHERE coupon_code='$coupon_code'");
                    if($data->quota && $data->quota <= $count_total_used->total){
                        $result = array(
                            'status' => 0,
                            'message' => "Mã voucher chỉ được sử dụng tối đa ".$data->quota." lần. Mã voucher này đã được sử dụng hết."
                        );
                        return response()->json($result);
                    }
                    $result = array(
                        'status' => 1,
                        'message' => 'ok',
                        'data'=>$data
                    );
                }
            }
        }else{
            $result = array(
                'status' => 0,
                'message' => 'Mã voucher không hợp lệ'
            );
        }
        return response()->json($result);
    }

    /**
     * Nhập học: Sale chọn Nguồn KH + Kênh nguồn ngách ở form thêm HĐ → cập nhật về khách hàng (crm_parents)
     * và học sinh (students) để báo cáo theo nguồn khớp; chỉ ghi khi khác giá trị cũ, có log.
     */
    /** Mong muốn / mục tiêu học tập của gia đình (Sale nhập khi nhập học) → students.aspiration (có log) */
    private function syncStudentAspiration($studentId, $aspiration)
    {
        if ($studentId <= 0 || $aspiration === null) return;
        $aspiration = trim(mb_substr((string)$aspiration, 0, 1000));
        $old = DB::table('students')->where('id', $studentId)->value('aspiration');
        if ($aspiration === '' || $aspiration === trim((string)$old)) return;
        DB::table('students')->where('id', $studentId)->update(['aspiration' => $aspiration, 'updated_at' => date('Y-m-d H:i:s'), 'updator_id' => Auth::user()->id]);
        \App\Models\LogStudents::logAdd($studentId, 'Cập nhật mong muốn/mục tiêu học tập khi nhập học: ' . $aspiration, Auth::user()->id);
    }

    private function syncStudentSource($studentId, $sourceId, $sourceDetailId)
    {
        if ($studentId <= 0 || $sourceId <= 0) return;
        if (!u::first("SELECT id FROM sources WHERE id = $sourceId")) return;
        if ($sourceDetailId > 0 && !u::first("SELECT id FROM source_detail WHERE id = $sourceDetailId AND source_id = $sourceId")) {
            $sourceDetailId = 0;
        }
        $detailVal = $sourceDetailId > 0 ? $sourceDetailId : null;
        $nameOf = function ($table, $id) {
            $r = (int)$id > 0 ? u::first("SELECT name FROM $table WHERE id = " . (int)$id) : null;
            return $r ? $r->name : '(trống)';
        };
        $newText = $nameOf('sources', $sourceId) . ' / ' . ($sourceDetailId > 0 ? $nameOf('source_detail', $sourceDetailId) : '(trống)');
        $userId = Auth::user()->id;

        $parent = u::first("SELECT cp.id, cp.source_id, cp.source_detail_id FROM crm_students cs JOIN crm_parents cp ON cp.id = cs.parent_id WHERE cs.lms_id = $studentId ORDER BY cs.id DESC LIMIT 1");
        if ($parent && ((int)$parent->source_id !== $sourceId || (int)$parent->source_detail_id !== $sourceDetailId)) {
            $oldText = $nameOf('sources', $parent->source_id) . ' / ' . $nameOf('source_detail', $parent->source_detail_id);
            u::updateSimpleRow(['source_id' => $sourceId, 'source_detail_id' => $detailVal], ['id' => (int)$parent->id], 'crm_parents');
            u::insertSimpleRow([
                'parent_id' => (int)$parent->id,
                'content' => "Cập nhật nguồn khi nhập học: từ `$oldText` thành `$newText`",
                'creator_id' => $userId,
                'created_at' => date('Y-m-d H:i:s'),
                'status' => 1,
            ], 'crm_parent_logs');
        }
        $student = u::first("SELECT id, source_id, source_detail_id FROM students WHERE id = $studentId");
        if ($student && ((int)$student->source_id !== $sourceId || (int)$student->source_detail_id !== $sourceDetailId)) {
            $oldText = $nameOf('sources', $student->source_id) . ' / ' . $nameOf('source_detail', $student->source_detail_id);
            u::updateSimpleRow(['source_id' => $sourceId, 'source_detail_id' => $detailVal], ['id' => $studentId], 'students');
            LogStudents::logAdd($studentId, "Cập nhật nguồn khi nhập học: từ `$oldText` thành `$newText`", $userId);
        }
    }

    public function add(Request $request)
    {
        if (!Auth::user()->canAccessStudent(data_get($request, 'student_id'))) {
            return $this->denyRecordAccess();
        }
        $student_info = u::getObject(['student_id'=>data_get($request, 'student_id'), 'status' => 1], 'term_student_user');
        $sale = $this->parentOwnerSale(data_get($request, 'student_id'), $student_info);
        $coupon_amount = data_get($request,'coupon_code_check') == 1 ? data_get($request, 'coupon_amount') : 0;
        $sibling_discount = data_get($request, 'sibling_discount') ? data_get($request, 'sibling_discount') : 0;
        $total_discount = (int)$coupon_amount + (int)data_get($request, 'discount_code_amount') + (int)data_get($request,'b2b_amount') + (int)$sibling_discount + $this->otherDiscountAmount($request);
        $total_discount = $total_discount < data_get($request, 'tuition_fee_receivable') ? $total_discount : data_get($request, 'tuition_fee_receivable');
        $last_contract = u::first("SELECT count_recharge FROM contracts WHERE student_id=".data_get($request, 'student_id')." AND status > 0 ORDER BY count_recharge DESC LIMIT 1");
        $count_recharge = data_get($request, 'type') ==0 ? -1 : ($last_contract ? $last_contract->count_recharge + 1 : 0);
        $contract_id = u::insertSimpleRow(array(
            'type' => data_get($request, 'type'),
           'student_id' => data_get($request, 'student_id'), 
           'branch_id' => data_get($student_info, 'branch_id'),
           'ceo_branch_id' => data_get($student_info, 'ceo_branch_id'),
           'ec_id' => $sale['ec_id'],
           'ec_leader_id' => $sale['ec_leader_id'],
           'cm_id' => data_get($student_info, 'cm_id'),
           'cm_leader_id' => data_get($student_info, 'cm_leader_id'),
           'product_id' => data_get($request, 'product_id'),
           'tuition_fee_id' => data_get($request, 'tuition_fee_id'),
           'init_tuition_fee_id' => data_get($request, 'tuition_fee_id'),
           'init_tuition_fee_amount' => data_get($request, 'tuition_fee_amount'),
           'init_tuition_fee_receivable' => data_get($request, 'tuition_fee_receivable'),
           'init_tuition_fee_session' => data_get($request, 'tuition_fee_session'),
           'init_total_charged'=>0,
           'must_charge' => data_get($request, 'total_amount'),
           'total_charged'=>0,
           'debt_amount' => data_get($request, 'total_amount'),
           'total_discount' => $total_discount,
           'discount_code_id' => data_get($request, 'discount_code_id'),
           'discount_code' => data_get($request, 'discount_code'),
           'discount_code_percent' => data_get($request, 'discount_code_percent'),
           'discount_code_amount' => data_get($request, 'discount_code_amount'),
           'discount_code_session' => data_get($request, 'discount_code_session'),
           'coupon_code' => data_get($request,'coupon_code_check') == 1 ? data_get($request, 'coupon_code') : '',
           'coupon_amount' => data_get($request,'coupon_code_check') == 1 ? data_get($request, 'coupon_amount') : 0,
           'coupon_session' => data_get($request,'coupon_code_check') == 1 ? data_get($request, 'coupon_session') : 0,
           'total_sessions' => data_get($request, 'total_session'),
           'real_sessions' => data_get($request, 'type') ==0  || data_get($request, 'total_amount') == 0? 0 : data_get($request, 'tuition_fee_session'),
           'bonus_sessions' => data_get($request, 'type') ==0 || data_get($request, 'total_amount') == 0? data_get($request, 'total_session') : ((int)data_get($request, 'total_session') - (int)data_get($request, 'tuition_fee_session')),
           'summary_sessions' => data_get($request, 'type') ==0 || data_get($request, 'total_amount') == 0 ? data_get($request, 'total_session') : 0, // chưa đóng phí
           'reservable_sessions' =>0, // khi nào có buổi summary_sessions mới được bảo lưu,
           'start_date'=> data_get($request, 'start_date'),
           'note'=> data_get($request, 'note'),
           'created_at'=>date('Y-m-d H:i:s'),
           'creator_id'=>Auth::user()->id,
           'status' => data_get($request, 'type') ==0 || data_get($request, 'total_amount') == 0 ? 3 : 1,
           'count_recharge' => $count_recharge,
           'b2b_campaign_id' => data_get($request,'b2b_campaign_id'),
           'b2b_amount' => data_get($request,'b2b_amount'),
           'b2b_bonus_session' => data_get($request,'b2b_bonus_session'),
           'sibling_discount' => $sibling_discount,
           'tuition_receivable' => data_get($request, 'tuition_receivable', data_get($request, 'total_amount')),
           'book_receivable' => data_get($request, 'book_receivable', 0),
           'scholarship_percent' => data_get($request, 'scholarship_percent', 0),
           'promo_extra_percent' => data_get($request, 'is_promo_extra') ? data_get($request, 'promo_extra_percent', 0) : 0,
           'checkin_group_percent' => data_get($request, 'is_checkin_group') ? data_get($request, 'checkin_group_percent', 0) : 0,
           'resident_percent' => data_get($request, 'is_resident') ? data_get($request, 'resident_percent', 0) : 0,
           'gift_note' => data_get($request, 'gift_note', ''),
        ) + $this->otherDiscountFields($request) + $this->registeredScheduleFields($request), 'contracts');

        $materials = data_get($request, 'materials', []);
        if (!empty($materials) && is_array($materials)) {
            foreach ($materials as $mat) {
                u::insertSimpleRow(array(
                    'contract_id' => $contract_id,
                    'material_id' => data_get($mat, 'material_id'),
                    'package_months' => data_get($mat, 'package_months', 0),
                    'quantity' => data_get($mat, 'quantity', 1),
                    'original_price' => data_get($mat, 'original_price', 0),
                    'discount_percent' => data_get($mat, 'discount_percent', 0),
                    'final_price' => data_get($mat, 'final_price', 0),
                    'created_at' => date('Y-m-d H:i:s'),
                ), 'contract_materials');
            }
        }

        if(data_get($request,'coupon_code_check') == 1){
            $coupon_info = u::getObject(['code'=>data_get($request, 'coupon_code')], 'coupons');
            if($coupon_info->quota == 1){
                u::updateSimpleRow(array(
                    'status'=> 2,
                    'checked_date'=>date('Y-m-d'),
                    'updated_at'=>date('Y-m-d H:i:s'),
                    'updator_id'=>Auth::user()->id,
                ), array('id'=>$coupon_info->id,'type'=>1), 'coupons');
            }
            u::insertSimpleRow(array(
                'contract_id' => $contract_id,
                'coupon_id' => $coupon_info->id,
                'created_at'=>date('Y-m-d H:i:s'),
                'creator_id'=>Auth::user()->id,
            ), 'coupon_logs');
        }
        $contract_code = str_pad((string)$contract_id, 6, '0', STR_PAD_LEFT);
        $contract_code = config('app.prefix_contract_code').$contract_code;
        u::updateSimpleRow(array('code'=>$contract_code), array('id'=>$contract_id), 'contracts');
        u::addLogContracts($contract_id);
        $this->syncStudentSource((int)data_get($request, 'student_id'), (int)data_get($request, 'source_id'), (int)data_get($request, 'source_detail_id'));
        $this->syncStudentAspiration((int)data_get($request, 'student_id'), $request->input('aspiration'));
        if ((int)data_get($request, 'type') > 0) {
            ParentsController::markPurchasedByStudent((int)data_get($request, 'student_id'), Auth::user()->id);
        }
        $text_mess = $count_recharge > 0 ? 'tái phí' : 'nhập học';
        LogStudents::logAdd(data_get($student_info, 'student_id'), 'Thêm mới hợp đồng '.$text_mess.' - '.$contract_code, Auth::user()->id);

        // Nếu Sale có nhập số tiền thu lần 1 ngay khi tạo hợp đồng => tự động lên phiếu thu chờ Kế toán duyệt
        $initial_payment_amount = (int) data_get($request, 'initial_payment_amount', 0);
        $receipt_code = null;
        if ($initial_payment_amount > 0) {
            $tmp_id = u::insertSimpleRow([
                'contract_id' => $contract_id,
                'charge_amount' => $initial_payment_amount,
                'debt_amount' => (int) data_get($request, 'total_amount') - $initial_payment_amount,
                'total_charged' => $initial_payment_amount,
                'charge_date' => data_get($request, 'initial_payment_date', date('Y-m-d')),
                'method' => (int) data_get($request, 'initial_payment_method', 1),
                'note' => data_get($request, 'initial_payment_note', 'Lên phiếu thu lần 1 khi nhập học'),
                'meta_data' => json_encode($request->input()),
                'created_at' => date('Y-m-d H:i:s'),
                'creator_id' => Auth::user()->id,
                'status' => 0,
            ], 'tmp_payments');
            $receipt_code = 'PT' . str_pad($tmp_id, 6, '0', STR_PAD_LEFT);
            u::updateSimpleRow(['code' => $receipt_code], ['id' => $tmp_id], 'tmp_payments');
            LogStudents::logAdd(
                data_get($student_info, 'student_id'),
                'Sale lên phiếu thu ' . $receipt_code . ' số tiền ' . u::formatCurrency($initial_payment_amount) . ' cho hợp đồng ' . $contract_code . ' (Chờ Kế toán duyệt)',
                Auth::user()->id
            );
        }

        // Tạo thêm các khoá học đi kèm / khoá tặng kèm 0đ trong cùng phiếu nhập học
        $extraCourses = data_get($request, 'extra_courses', []);
        $childContracts = [];
        if (is_array($extraCourses) && !empty($extraCourses)) {
            $hasParentCol = self::hasParentContractCol();
            $mainStartDate = data_get($request, 'start_date');
            $mainRegSchedule = self::hasRegisteredSchedule() ? data_get($request, 'registered_schedule') : null;
            foreach ($extraCourses as $ec) {
                $childProductId = (int)data_get($ec, 'product_id', 0);
                if ($childProductId <= 0) {
                    continue;
                }
                $isGift = (bool)data_get($ec, 'is_gift', true);
                $childFeeId = (int)data_get($ec, 'tuition_fee_id', 0);
                $feeObj = $childFeeId > 0 ? DB::table('tuition_fee')->where('id', $childFeeId)->first() : null;
                $childSessions = (int)data_get($ec, 'total_sessions', 0);
                if ($childSessions <= 0 && $feeObj) {
                    $childSessions = (int)$feeObj->session;
                }
                if ($childSessions <= 0) {
                    continue;
                }
                $feePrice = $feeObj ? (int)$feeObj->price : 0;
                $feeReceivable = $feeObj ? (int)$feeObj->receivable : $feePrice;
                $childMustCharge = $isGift ? 0 : max(0, (int)preg_replace('/[^0-9]/', '', (string)data_get($ec, 'must_charge', $feeReceivable)));
                $childIsZero = $isGift || $childMustCharge === 0;
                $childStartDate = trim((string)data_get($ec, 'start_date', '')) ?: $mainStartDate;
                $childNoteRaw = trim((string)data_get($ec, 'note', ''));
                $prefixNote = $childIsZero ? "Khoá tặng kèm HĐ {$contract_code}" : "Đăng ký kèm HĐ {$contract_code}";
                $childNote = $childNoteRaw !== '' ? ($prefixNote . ' - ' . $childNoteRaw) : $prefixNote;

                $childRow = [
                    'type' => 1,
                    'student_id' => (int)data_get($request, 'student_id'),
                    'branch_id' => data_get($student_info, 'branch_id'),
                    'ceo_branch_id' => data_get($student_info, 'ceo_branch_id'),
                    'ec_id' => $sale['ec_id'],
                    'ec_leader_id' => $sale['ec_leader_id'],
                    'cm_id' => data_get($student_info, 'cm_id'),
                    'cm_leader_id' => data_get($student_info, 'cm_leader_id'),
                    'product_id' => $childProductId,
                    'tuition_fee_id' => $childFeeId > 0 ? $childFeeId : null,
                    'init_tuition_fee_id' => $childFeeId > 0 ? $childFeeId : null,
                    'init_tuition_fee_amount' => $feePrice,
                    'init_tuition_fee_receivable' => $feeReceivable,
                    'init_tuition_fee_session' => $childSessions,
                    'init_total_charged' => 0,
                    'must_charge' => $childMustCharge,
                    'total_charged' => 0,
                    'debt_amount' => $childMustCharge,
                    'total_discount' => $childIsZero ? $feeReceivable : max(0, $feeReceivable - $childMustCharge),
                    'total_sessions' => $childSessions,
                    'real_sessions' => $childIsZero ? 0 : $childSessions,
                    'bonus_sessions' => $childIsZero ? $childSessions : 0,
                    'summary_sessions' => $childIsZero ? $childSessions : 0,
                    'left_sessions' => $childIsZero ? $childSessions : 0,
                    'reservable_sessions' => 0,
                    'start_date' => $childStartDate,
                    'note' => $childNote,
                    'created_at' => date('Y-m-d H:i:s'),
                    'creator_id' => Auth::user()->id,
                    'status' => $childIsZero ? 3 : 1,
                    'count_recharge' => $count_recharge,
                    'tuition_receivable' => $childMustCharge,
                    'book_receivable' => 0,
                ];
                if ($hasParentCol) {
                    $childRow['parent_contract_id'] = $contract_id;
                }
                if (self::hasRegisteredSchedule()) {
                    $childRow['registered_schedule'] = trim((string)data_get($ec, 'registered_schedule', '')) ?: $mainRegSchedule;
                }

                $childId = u::insertSimpleRow($childRow, 'contracts');
                $childCode = config('app.prefix_contract_code') . str_pad((string)$childId, 6, '0', STR_PAD_LEFT);
                u::updateSimpleRow(['code' => $childCode], ['id' => $childId], 'contracts');
                u::addLogContracts($childId);
                LogStudents::logAdd(
                    data_get($student_info, 'student_id'),
                    ($childIsZero ? 'Thêm khoá tặng kèm 0đ ' : 'Thêm khoá đăng ký kèm ') . $childCode . ' (theo HĐ ' . $contract_code . ')',
                    Auth::user()->id
                );
                $childContracts[] = ['id' => $childId, 'code' => $childCode, 'is_gift' => $childIsZero];
            }
        }

        $extraMsg = !empty($childContracts)
            ? '. Đã tạo thêm ' . count($childContracts) . ' khoá đi kèm (' . implode(', ', array_column($childContracts, 'code')) . ').'
            : '';

        $result = array(
            'status' => 1,
            'message' => 'Thêm mới '.$text_mess.' thành công' . ($receipt_code ? ". Đã tạo phiếu thu {$receipt_code} chờ Kế toán duyệt." : "") . $extraMsg,
            'contract_id' => $contract_id,
            'receipt_code' => $receipt_code,
            'child_contracts' => $childContracts,
        );
        return response()->json($result);
    }

    public function list(Request $request)
    {
        $branch_id = isset($request->branch_id) ? $request->branch_id : [];
        $keyword = isset($request->keyword) ? $request->keyword : '';
        $end_date = isset($request->end_date) ? $request->end_date : '';
        $start_date = isset($request->start_date) ? $request->start_date : '';
        $type_contract = isset($request->type_contract) ? $request->type_contract : 0;
        $debt_status = isset($request->debt_status) ? $request->debt_status : '';
        $ec_ids = array_filter(array_map('intval', (array) data_get($request, 'ec_id', [])));

        $pagination = (object)$request->pagination;
        $page = isset($pagination->cpage) ? (int) $pagination->cpage : 1;
        $limit = isset($pagination->limit) ? (int) $pagination->limit : 20;
        $offset = $page == 1 ? 0 : $limit * ($page-1);
        $limitation =  $limit > 0 ? " LIMIT $offset, $limit": "";
        $cond = " c.status > 0 ";
        $cond .= " AND c.branch_id IN (" . Auth::user()->getBranchesHasUser().")";
        $saleStaffIds = Auth::user()->getSaleAllowedStaffIds();
        if (!empty($saleStaffIds)) {
            $cond .= " AND (c.ec_id IN ($saleStaffIds) OR c.ec_leader_id IN ($saleStaffIds) OR c.creator_id IN ($saleStaffIds)
                OR EXISTS (SELECT 1 FROM term_student_user tsu WHERE tsu.student_id = c.student_id AND (tsu.ec_id IN ($saleStaffIds) OR tsu.ec_leader_id IN ($saleStaffIds)))) ";
        }

        if (!empty($branch_id)) {
            $cond .= " AND c.branch_id IN (".implode(",",$branch_id).")";
        }
        
        if (!empty($ec_ids)) {
            $cond .= " AND c.ec_id IN (" . implode(',', $ec_ids) . ")";
        }

        if ($keyword !== '') {
            $kw = DB::getPdo()->quote('%' . addcslashes(trim((string)$keyword), '%_\\') . '%');
            $cond .= " AND (s.lms_code LIKE $kw OR s.lms_id LIKE $kw OR s.name LIKE $kw OR c.code LIKE $kw";
            // Tìm theo SĐT phụ huynh (bỏ khoảng trắng, dấu chấm, gạch ngang khi gõ)
            $phone = preg_replace('/[^0-9+]/', '', (string)$keyword);
            if (strlen($phone) >= 3) {
                $kp = DB::getPdo()->quote('%' . $phone . '%');
                $cond .= " OR s.gud_mobile1 LIKE $kp OR s.gud_mobile2 LIKE $kp
                    OR EXISTS (SELECT 1 FROM crm_students AS cs JOIN crm_parents AS cp ON cp.id = cs.parent_id
                        WHERE cs.lms_id = s.id AND (cp.mobile_1 LIKE $kp OR cp.mobile_2 LIKE $kp))";
            }
            $cond .= ") ";
        }

        if ($end_date !== '') {
            $cond .= " AND c.created_at < '$end_date 23:59:59'";
        }
        if ($start_date !== '') {
            $cond .= " AND c.created_at > '$start_date 00:00:00'";
        }
        if ($type_contract == 1) {
            // Không giới hạn count_recharge để hiển thị cả hợp đồng nhập học mới và tái phí
        } elseif ($type_contract == 2) {
            $cond .= " AND c.count_recharge > 0 ";
        }

        if ($debt_status === 'debt' || $debt_status === '1') {
            $cond .= " AND c.debt_amount > 0 ";
        } elseif ($debt_status === 'no_debt' || $debt_status === '2') {
            $cond .= " AND c.debt_amount = 0 ";
        }
        
        $order_by = " ORDER BY c.id DESC ";

        $total = u::first("SELECT count(s.id) AS total 
            FROM contracts AS c LEFT JOIN students AS s ON s.id=c.student_id WHERE $cond");
        
        $list = u::query("SELECT c.id AS contract_id, s.name, s.lms_code,  s.lms_id, 
                (SELECT name FROM branches WHERE id =c.branch_id) AS branch_name,
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.ec_id) AS ec_name,
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id= c.cm_id) AS cm_name,
                (SELECT name FROM products WHERE id =c.product_id) AS product_name,
                c.code, (SELECT name FROM tuition_fee WHERE id=c.tuition_fee_id) AS tuition_fee_name,
                c.start_date, c.end_date, c.enrolment_start_date, c.class_id, (SELECT cls_name FROM classes WHERE id = c.class_id) AS class_name,
                c.total_sessions,c.bonus_sessions, c.real_sessions, c.init_tuition_fee_amount, c.must_charge, c.debt_amount, c.total_charged, c.status, c.type, c.summary_sessions,
                " . (self::hasRegisteredSchedule() ? "c.registered_schedule" : "NULL") . " AS registered_schedule,
                " . (self::hasParentContractCol()
                    ? "c.parent_contract_id, (SELECT code FROM contracts WHERE id = c.parent_contract_id) AS parent_contract_code, (SELECT COUNT(id) FROM contracts WHERE parent_contract_id = c.id AND status > 0) AS child_contracts_count,"
                    : "NULL AS parent_contract_id, NULL AS parent_contract_code, 0 AS child_contracts_count,") . "
                (SELECT COUNT(tp.id) FROM tmp_payments AS tp WHERE tp.contract_id = c.id AND tp.status = 0) AS pending_receipts_count
            FROM contracts AS c 
                LEFT JOIN students AS s ON s.id=c.student_id
            WHERE $cond $order_by $limitation");
        foreach($list AS $k=> $row){
            $list[$k]->label_status = u::genStatusStudent($row->status, $row->type);
        }
        $data = u::makingPagination($list, $total->total, $page, $limit);
        return response()->json($data);
    }

    public function delete(Request $request){
        $contract_id = (int) data_get($request, 'contract_id');
        if (!Auth::user()->canAccessContract($contract_id)) {
            return $this->denyRecordAccess();
        }
        $contract_info = u::first("SELECT student_id, code FROM contracts WHERE id=$contract_id");
        u::query("DELETE FROM contracts WHERE id =".$contract_id);

        LogStudents::logAdd(data_get($contract_info, 'student_id'), 'Hủy hợp đồng nhập học - '.data_get($contract_info, 'code'), Auth::user()->id);
        $result = array(
            'status' => 1,
            'message' => 'Hủy hợp đồng nhập học '.data_get($contract_info, 'code').' thành công.'
        );
        return response()->json($result);
    } 

    /**
     * Giảm trừ khác (nhập tay để khớp số tiền thu thực tế).
     */
    /**
     * Sale của HĐ mới = người phụ trách khách hàng (crm_parents.owner_id) của học sinh,
     * EC leader = quản lý trực tiếp của người đó. Không xác định được thì dùng term_student_user.
     */
    private function parentOwnerSale($studentId, $studentInfo)
    {
        $owner = u::first("SELECT u.id, u.manager_id
            FROM crm_students AS cs
                JOIN crm_parents AS p ON p.id = cs.parent_id
                JOIN users AS u ON u.id = p.owner_id
            WHERE cs.lms_id = " . (int)$studentId . " AND p.owner_id > 0
            ORDER BY cs.id DESC LIMIT 1");
        if ($owner) {
            return ['ec_id' => (int)$owner->id, 'ec_leader_id' => $owner->manager_id ?: null];
        }
        return ['ec_id' => data_get($studentInfo, 'ec_id'), 'ec_leader_id' => data_get($studentInfo, 'ec_leader_id')];
    }

    private function otherDiscountAmount($request)
    {
        return max(0, (int) data_get($request, 'other_discount_amount', 0));
    }

    /**
     * Trường giảm trừ khác để ghi vào bảng contracts.
     * Chỉ ghi khi DB đã có cột (migration 2026_11_17_000001 chưa chạy thì bỏ qua, không lỗi).
     */
    private function otherDiscountFields($request)
    {
        static $hasColumns = null;
        if ($hasColumns === null) {
            $hasColumns = Schema::hasColumn('contracts', 'other_discount_amount')
                && Schema::hasColumn('contracts', 'other_discount_note');
        }
        if (!$hasColumns) {
            return [];
        }
        $amount = $this->otherDiscountAmount($request);
        $note = trim((string) data_get($request, 'other_discount_note', ''));
        $fields = [
            'other_discount_amount' => $amount,
            'other_discount_note' => $amount > 0 ? mb_substr($note, 0, 500) : null,
        ];

        // Cách tính ưu đãi STEMKey: cascade = Giảm dần (mặc định), base = Theo giá gốc
        static $hasDiscountMode = null;
        if ($hasDiscountMode === null) {
            $hasDiscountMode = Schema::hasColumn('contracts', 'discount_mode');
        }
        if ($hasDiscountMode) {
            $fields['discount_mode'] = data_get($request, 'discount_mode') === 'base' ? 'base' : 'cascade';
        }
        return $fields;
    }

    /** Có cột contracts.registered_schedule chưa (migration 2026_12_02_000002) */
    public static function hasRegisteredSchedule()
    {
        static $has = null;
        if ($has === null) {
            $has = Schema::hasColumn('contracts', 'registered_schedule');
        }
        return $has;
    }

    /**
     * Lịch học đăng ký: nhận array/chuỗi mã ca (T2-1 ... T6-2, T7-1..5, CN-1,2,4,5), lưu chuỗi "T2-1,T7-2".
     * Chỉ ghi khi request có gửi field và DB đã có cột.
     */
    private function registeredScheduleFields($request)
    {
        if (!self::hasRegisteredSchedule() || !$request->has('registered_schedule')) {
            return [];
        }
        $raw = data_get($request, 'registered_schedule');
        $codes = is_array($raw) ? $raw : explode(',', (string)$raw);
        $valid = [];
        foreach ($codes as $code) {
            $code = strtoupper(trim((string)$code));
            if (preg_match('/^(T[2-6]-[12]|T7-[12345]|CN-[1245])$/', $code)) {
                $valid[$code] = 1;
            }
        }
        return ['registered_schedule' => $valid ? implode(',', array_keys($valid)) : null];
    }

    public function isManagerOrAccountant()
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        // 999999: Quản trị hệ thống, 686868: Giám đốc trung tâm / BGĐ, 1000002: Kế toán
        if ($user->checkRole('999999') || $user->checkRole('686868') || $user->checkRole('1000002')) {
            return true;
        }

        $roles = u::query("SELECT r.code, r.name FROM role_has_user ru JOIN roles r ON r.id = ru.role_id WHERE ru.user_id = {$user->id} AND ru.role_id IN (".\App\Services\ActiveRole::sqlIn($user->id).")");
        foreach ($roles as $r) {
            $code = strtolower($r->code ?? '');
            $name = strtolower($r->name ?? '');
            if (in_array($code, ['admin', 'ceo', 'cashier']) || in_array($name, ['admin', 'ceo', 'cashier', 'kế toán'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tính thử ngày kết thúc dự kiến cho form thêm/sửa HĐ (chưa lưu):
     * ngày dự kiến học + tổng số buổi theo lịch học đăng ký (HĐ đã xếp lớp: theo thứ học của lớp), trừ nghỉ lễ/bảo lưu.
     */
    public function estimateEndDate(Request $request)
    {
        $contractId = (int)data_get($request, 'contract_id');
        $c = null;
        if ($contractId > 0) {
            if (!Auth::user()->canAccessContract($contractId)) return $this->denyRecordAccess();
            $c = DB::table('contracts')->where('id', $contractId)->first();
        }
        $start = data_get($request, 'start_date');
        $sessions = (int)data_get($request, 'total_session');
        $branchId = (int)data_get($request, 'branch_id') ?: (int)data_get($c, 'branch_id');
        $productId = (int)data_get($request, 'product_id') ?: (int)data_get($c, 'product_id');
        $days = $c ? \App\Services\ContractEndDate::daysFromClass((int)$c->class_id) : [];
        $basis = 'class';
        if ($days) {
            // Đã xếp lớp: tính theo ngày vào lớp + số buổi thực có của HĐ
            if (!empty($c->enrolment_start_date)) $start = $c->enrolment_start_date;
            if ((int)$c->summary_sessions > 0) $sessions = (int)$c->summary_sessions;
        } else {
            $basis = 'registered';
            $days = \App\Services\ContractEndDate::daysFromSchedule(data_get($request, 'registered_schedule'));
        }
        $end = \App\Services\ContractEndDate::estimate($start, $sessions, $days, $branchId, $productId, $contractId);
        $message = '';
        if (!$end) {
            if (!$start) $message = 'Chọn ngày dự kiến học';
            elseif ($sessions <= 0) $message = 'Chưa có tổng số buổi học';
            else $message = 'Chọn lịch học đăng ký để tính';
        }
        return response()->json((object)['status' => $end ? 1 : 0, 'message' => $message, 'data' => (object)['end_date' => $end, 'basis' => $end ? $basis : null]]);
    }

    public function show(Request $request,$contract_id)
    {
        $contract_id = (int)$contract_id;
        $saleCond = "";
        $saleStaffIds = Auth::user()->getSaleAllowedStaffIds();
        if (!empty($saleStaffIds)) {
            $saleCond = " AND (c.ec_id IN ($saleStaffIds) OR c.ec_leader_id IN ($saleStaffIds) OR c.creator_id IN ($saleStaffIds)
                OR EXISTS (SELECT 1 FROM term_student_user tsu WHERE tsu.student_id = c.student_id AND (tsu.ec_id IN ($saleStaffIds) OR tsu.ec_leader_id IN ($saleStaffIds)))) ";
        }
        $data = u::first("SELECT c.*,c.id AS contract_id, s.name, s.lms_code, s.gud_name1, s.gud_mobile1, s.address, s.gud_email1,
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
            c.b2b_campaign_id,c.b2b_amount, c.b2b_bonus_session,
            (SELECT count(id) FROM students WHERE gud_mobile1 = s.gud_mobile1 AND s.id != id) AS count_sibling,
            COALESCE(NULLIF((SELECT cp.source_id FROM crm_students cs JOIN crm_parents cp ON cp.id = cs.parent_id WHERE cs.lms_id = c.student_id ORDER BY cs.id DESC LIMIT 1), 0), NULLIF(s.source_id, 0)) AS source_id,
            COALESCE(NULLIF((SELECT cp.source_detail_id FROM crm_students cs JOIN crm_parents cp ON cp.id = cs.parent_id WHERE cs.lms_id = c.student_id ORDER BY cs.id DESC LIMIT 1), 0), NULLIF(s.source_detail_id, 0)) AS source_detail_id
        FROM contracts AS c 
            LEFT JOIN students AS s ON s.id=c.student_id WHERE c.id=$contract_id $saleCond");
        if ($data) {
            $srcRow = (int)$data->source_id > 0 ? u::first("SELECT name FROM sources WHERE id = " . (int)$data->source_id) : null;
            $srcDetailRow = (int)$data->source_detail_id > 0 ? u::first("SELECT name FROM source_detail WHERE id = " . (int)$data->source_detail_id) : null;
            $data->source_name = $srcRow ? $srcRow->name : '';
            $data->source_detail_name = $srcDetailRow ? $srcDetailRow->name : '';
            $data->materials = u::query("SELECT cm.*, m.name AS material_name, m.code AS material_code 
                FROM contract_materials AS cm 
                JOIN materials AS m ON m.id = cm.material_id 
                WHERE cm.contract_id = $contract_id");
            $data->can_edit_all = $this->isManagerOrAccountant();
            $data->receipts = u::query("SELECT tp.id, tp.code, tp.charge_amount, tp.charge_date, tp.method, tp.note, tp.status, tp.created_at, tp.approved_at,
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id=tp.creator_id) AS creator_name,
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id=tp.approver_id) AS approver_name
                FROM tmp_payments AS tp 
                WHERE tp.contract_id = $contract_id 
                ORDER BY tp.id DESC");
            $data->payments = u::query("SELECT p.id, p.code, p.amount, p.charge_date, p.method, p.note, p.created_at,
                (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id=p.creator_id) AS creator_name
                FROM payments AS p 
                WHERE p.contract_id = $contract_id 
                ORDER BY p.id DESC");
        }
        return response()->json($data);
    }

    public function update(Request $request)
    {
        $contract_id = (int) data_get($request, 'id');
        if (!Auth::user()->canAccessContract($contract_id)) {
            return $this->denyRecordAccess();
        }
        $pre_update_contract_info = u::getObject(['id'=>$contract_id], 'contracts');
        if (!$pre_update_contract_info) {
            return response()->json(['status' => 0, 'message' => 'Hợp đồng không tồn tại.'], 404);
        }

        $can_edit_all = $this->isManagerOrAccountant();

        // Nguồn KH + Kênh nguồn ngách (Sale & quản lý đều sửa được) → ghi về khách hàng / học sinh
        $this->syncStudentSource((int)data_get($pre_update_contract_info, 'student_id'), (int)data_get($request, 'source_id'), (int)data_get($request, 'source_detail_id'));

        // 1. Cập nhật Sách & Học liệu mua kèm (Áp dụng cho cả Sale và Ban Giám đốc / Kế toán)
        $materials = data_get($request, 'materials', []);
        u::query("DELETE FROM contract_materials WHERE contract_id = $contract_id");
        $book_receivable = 0;
        if (!empty($materials) && is_array($materials)) {
            foreach ($materials as $mat) {
                $final_price = (int)data_get($mat, 'final_price', 0);
                $book_receivable += $final_price;
                u::insertSimpleRow(array(
                    'contract_id' => $contract_id,
                    'material_id' => data_get($mat, 'material_id'),
                    'package_months' => data_get($mat, 'package_months', 0),
                    'quantity' => data_get($mat, 'quantity', 1),
                    'original_price' => data_get($mat, 'original_price', 0),
                    'discount_percent' => data_get($mat, 'discount_percent', 0),
                    'final_price' => $final_price,
                    'created_at' => date('Y-m-d H:i:s'),
                ), 'contract_materials');
            }
        }

        // 2. Kiểm tra quyền của Sale
        if (!$can_edit_all) {
            // SALE: Khóa quyền sửa "Thông tin đăng ký học". Chỉ cho phép cập nhật Sách/Học liệu và Ghi chú
            $tuition_receivable = (int)data_get($pre_update_contract_info, 'tuition_receivable', data_get($pre_update_contract_info, 'must_charge'));
            $must_charge = $tuition_receivable + $book_receivable;
            $total_charged = (int)data_get($pre_update_contract_info, 'total_charged', 0);
            $debt_amount = $must_charge - $total_charged > 0 ? $must_charge - $total_charged : 0;

            u::updateSimpleRow([
                'book_receivable' => $book_receivable,
                'must_charge' => $must_charge,
                'debt_amount' => $debt_amount,
                'note' => data_get($request, 'note', data_get($pre_update_contract_info, 'note')),
                'gift_note' => data_get($request, 'gift_note', data_get($pre_update_contract_info, 'gift_note')),
                'updated_at' => date('Y-m-d H:i:s'),
                'updator_id' => Auth::user()->id,
            ] + $this->registeredScheduleFields($request), ['id' => $contract_id], 'contracts');

            u::addLogContracts($contract_id);
            LogStudents::logAdd(data_get($pre_update_contract_info, 'student_id'), 'Sale cập nhật Sách/Học liệu và Ghi chú hợp đồng - ' . data_get($pre_update_contract_info, 'code'), Auth::user()->id);

            return response()->json([
                'status' => 1,
                'message' => 'Cập nhật thành công (Chỉ lưu Sách/Học liệu và Ghi chú do tài khoản Sale bị khóa quyền sửa thông tin đăng ký học)'
            ]);
        }

        // 3. BAN GIÁM ĐỐC & KẾ TOÁN: Toàn quyền cập nhật tất cả thông tin hợp đồng
        $student_info = u::getObject(['student_id'=>data_get($request, 'student_id', data_get($pre_update_contract_info, 'student_id')), 'status' => 1], 'term_student_user');
        $coupon_amount = data_get($request,'coupon_code_check') == 1 ? data_get($request, 'coupon_amount') : 0;
        $sibling_discount = data_get($request, 'sibling_discount') ? data_get($request, 'sibling_discount') : 0;
        $total_discount = (int)$coupon_amount + (int)data_get($request, 'discount_code_amount') + (int)data_get($request,'b2b_amount') + (int)$sibling_discount + $this->otherDiscountAmount($request);
        $total_discount = $total_discount < data_get($request, 'tuition_fee_amount') ? $total_discount : data_get($request, 'tuition_fee_amount');
        // Admin/Kế toán chọn lại EC / EC leader → ưu tiên giá trị trên form, mặc định giữ như cũ
        $new_ec_id = (int)data_get($request, 'ec_id', 0) ?: (int)data_get($student_info, 'ec_id', data_get($pre_update_contract_info, 'ec_id'));
        $new_ec_leader_id = (int)data_get($request, 'ec_leader_id', 0) ?: (int)data_get($student_info, 'ec_leader_id', data_get($pre_update_contract_info, 'ec_leader_id'));
        foreach (['EC' => $new_ec_id, 'EC leader' => $new_ec_leader_id] as $label => $uid) {
            if ($uid && !DB::selectOne("SELECT id FROM users WHERE id = ?", [$uid])) {
                return response()->json(['status' => 0, 'message' => "$label không tồn tại."], 422);
            }
        }
        if ($new_ec_leader_id && $new_ec_leader_id !== (int)data_get($pre_update_contract_info, 'ec_leader_id')
            && !DB::selectOne("SELECT 1 FROM role_has_user AS ru JOIN roles AS r ON r.id = ru.role_id WHERE ru.user_id = ? AND r.code = ?", [$new_ec_leader_id, \App\Enums\SystemCode::ROLE_EC_LEADER])) {
            return response()->json(['status' => 0, 'message' => 'EC Leader phải là trưởng nhóm kinh doanh.'], 422);
        }
        $payment = u::first("SELECT SUM(amount) AS total FROM payments WHERE contract_id=$contract_id");
        $total_amount = data_get($payment, 'total', 0);
        $availableSession = (int) data_get($request, 'tuition_fee_session') && (int)data_get($request, 'total_amount') ? 
            round($total_amount / ((int)data_get($request, 'total_amount')/(int)data_get($request, 'tuition_fee_session'))) : 0; 
        $availableSession = $availableSession - (int)data_get($pre_update_contract_info, 'last_done_sessions') > 0 ? $availableSession - (int)data_get($pre_update_contract_info, 'last_done_sessions') : 0;
            
        u::updateSimpleRow(array(
            'type' => data_get($request, 'type'),
           'student_id' => data_get($request, 'student_id', data_get($pre_update_contract_info, 'student_id')), 
           'branch_id' => data_get($student_info, 'branch_id', data_get($pre_update_contract_info, 'branch_id')),
           'ceo_branch_id' => data_get($student_info, 'ceo_branch_id', data_get($pre_update_contract_info, 'ceo_branch_id')),
           'ec_id' => $new_ec_id,
           'ec_leader_id' => $new_ec_leader_id,
           'cm_id' => data_get($student_info, 'cm_id', data_get($pre_update_contract_info, 'cm_id')),
           'cm_leader_id' => data_get($student_info, 'cm_leader_id', data_get($pre_update_contract_info, 'cm_leader_id')),
           'product_id' => data_get($request, 'product_id'),
           'tuition_fee_id' => data_get($request, 'tuition_fee_id'),
           'init_tuition_fee_id' => data_get($request, 'tuition_fee_id'),
           'init_tuition_fee_amount' => data_get($request, 'tuition_fee_amount'),
           'init_tuition_fee_receivable' => data_get($request, 'tuition_fee_receivable'),
           'init_tuition_fee_session' => data_get($request, 'tuition_fee_session'),
           'init_total_charged'=>$total_amount,
           'must_charge' => data_get($request, 'total_amount'),
           'total_charged'=> $total_amount,
           'debt_amount' => data_get($request, 'total_amount') - $total_amount > 0 ? data_get($request, 'total_amount') - $total_amount : 0,
           'total_discount'=> $total_discount, 
           'discount_code_id' => data_get($request, 'discount_code_id'),
           'discount_code' => data_get($request, 'discount_code'),
           'discount_code_percent' => data_get($request, 'discount_code_percent'),
           'discount_code_amount' => data_get($request, 'discount_code_amount'),
           'discount_code_session' => data_get($request, 'discount_code_session'),
           'coupon_code' => data_get($request,'coupon_code_check') == 1 ? data_get($request, 'coupon_code') : '',
           'coupon_amount' => data_get($request,'coupon_code_check') == 1 ? data_get($request, 'coupon_amount') : 0,
           'coupon_session' => data_get($request,'coupon_code_check') == 1 ? data_get($request, 'coupon_session') : 0,
           'total_sessions' => data_get($request, 'total_session'),
           'real_sessions' => data_get($request, 'type') ==0 || data_get($request, 'total_amount') == 0 ? 0 : data_get($request, 'tuition_fee_session'),
           'bonus_sessions' => data_get($request, 'type') ==0 || data_get($request, 'total_amount') == 0 ? data_get($request, 'total_session') : ((int)data_get($request, 'total_session') - (int)data_get($request, 'tuition_fee_session')),
           'summary_sessions' => data_get($request, 'type') ==0 || data_get($request, 'total_amount') == 0 ? data_get($request, 'total_session') : $availableSession,
           'reservable_sessions' =>0,
           'start_date'=> data_get($request, 'start_date'),
           'note'=> data_get($request, 'note'),
           'updated_at'=>date('Y-m-d H:i:s'),
           'updator_id'=>Auth::user()->id,
           'left_sessions' => $availableSession - (int)data_get($pre_update_contract_info, 'done_sessions'), 
           'status' => data_get($request, 'type') ==0 || data_get($request, 'total_amount') == 0 ? 3 : 1, 
           'b2b_campaign_id' => data_get($request,'b2b_campaign_id'),
           'b2b_amount' => data_get($request,'b2b_amount'),
           'b2b_bonus_session' => data_get($request,'b2b_bonus_session'),
           'sibling_discount' => $sibling_discount,
           'tuition_receivable' => data_get($request, 'tuition_receivable', data_get($request, 'total_amount')),
           'book_receivable' => $book_receivable,
           'scholarship_percent' => data_get($request, 'scholarship_percent', 0),
           'promo_extra_percent' => data_get($request, 'is_promo_extra') ? data_get($request, 'promo_extra_percent', 0) : 0,
           'checkin_group_percent' => data_get($request, 'is_checkin_group') ? data_get($request, 'checkin_group_percent', 0) : 0,
           'resident_percent' => data_get($request, 'is_resident') ? data_get($request, 'resident_percent', 0) : 0,
           'gift_note' => data_get($request, 'gift_note', ''),
        ) + $this->otherDiscountFields($request) + $this->registeredScheduleFields($request), ['id'=>$contract_id],'contracts');

        if(data_get($pre_update_contract_info, 'coupon_code') && (data_get($request,'coupon_code_check') != 1 || data_get($pre_update_contract_info, 'coupon_code') != data_get($request, 'coupon_code'))){
            $pre_coupon = u::getObject(['code'=>data_get($pre_update_contract_info, 'coupon_code')], 'coupons');
            u::query("DELETE FROM coupon_logs WHERE contract_id = $contract_id AND coupon_id = ".data_get($pre_coupon, 'id'));
            u::updateSimpleRow(array(
                'status'=> 1,
                'checked_date'=>null, 
                'updated_at'=>date('Y-m-d H:i:s'),
                'updator_id'=>Auth::user()->id,
            ), array('id'=>$pre_coupon->id, 'type'=>1), 'coupons');
        }
        if((!data_get($pre_update_contract_info, 'coupon_code') || data_get($pre_update_contract_info, 'coupon_code') != data_get($request, 'coupon_code'))  
            && data_get($request,'coupon_code_check') == 1){
            $coupon_info = u::getObject(['code'=>data_get($request, 'coupon_code')], 'coupons');
            if($coupon_info->quota == 1){
                u::updateSimpleRow(array(
                    'status'=> 2,
                    'checked_date'=>date('Y-m-d'),
                    'updated_at'=>date('Y-m-d H:i:s'),
                    'updator_id'=>Auth::user()->id,
                ), array('id'=>$coupon_info->id, 'type'=>1), 'coupons');
            }
            u::insertSimpleRow(array(
                'contract_id' => $contract_id,
                'coupon_id' => $coupon_info->id,
                'created_at'=>date('Y-m-d H:i:s'),
                'creator_id'=>Auth::user()->id,
            ), 'coupon_logs');
        }
        $contract_code = str_pad((string)$contract_id, 6, '0', STR_PAD_LEFT);
        $contract_code = config('app.prefix_contract_code').$contract_code;
        u::updateSimpleRow(array('code'=>$contract_code), array('id'=>$contract_id), 'contracts');
        $this->syncContractEc($pre_update_contract_info, $new_ec_id, $new_ec_leader_id, (bool)data_get($request, 'transfer_student_owner', false));
        u::addLogContracts($contract_id);
        $text_mess = data_get($pre_update_contract_info, 'count_recharge') > 0 ? 'tái phí' : 'nhập học';

        $result = array(
            'status' => 1,
            'message' => 'Cập nhật thông tin '.$text_mess.' thành công'
        );
        return response()->json($result);
    }

    /**
     * Chuyển giao hợp đồng + doanh thu sang EC mới (chỉ gọi ở nhánh Admin/Kế toán):
     * payments (doanh thu thực thu), report_* (bảng tổng hợp) theo contract_id;
     * tuỳ chọn chuyển luôn quyền quản lý học sinh (term_student_user).
     */
    private function syncContractEc($pre, $newEcId, $newEcLeaderId, $transferStudentOwner)
    {
        $contractId = (int)data_get($pre, 'id');
        $oldEcId = (int)data_get($pre, 'ec_id');
        $oldEcLeaderId = (int)data_get($pre, 'ec_leader_id');
        if (!$contractId || ($oldEcId === $newEcId && $oldEcLeaderId === $newEcLeaderId && !$transferStudentOwner)) {
            return;
        }
        if ($oldEcId !== $newEcId) {
            DB::update("UPDATE payments SET ec_id = ? WHERE contract_id = ?", [$newEcId, $contractId]);
            DB::update("UPDATE report_pending SET ec_id = ? WHERE contract_id = ?", [$newEcId, $contractId]);
            DB::update("UPDATE report_reserve SET ec_id = ? WHERE contract_id = ?", [$newEcId, $contractId]);
        }
        DB::update("UPDATE report_renews SET ec_id = ?, ec_leader_id = ? WHERE contract_id = ?", [$newEcId, $newEcLeaderId, $contractId]);

        $studentId = (int)data_get($pre, 'student_id');
        if ($transferStudentOwner && $studentId) {
            DB::update("UPDATE term_student_user SET ec_id = ?, ec_leader_id = ?, updated_at = ?, updator_id = ? WHERE student_id = ? AND status = 1",
                [$newEcId, $newEcLeaderId, date("Y-m-d H:i:s"), (int)Auth::user()->id, $studentId]);
        }

        $names = [];
        foreach (DB::select("SELECT id, name FROM users WHERE id IN (?, ?, ?, ?)", [$oldEcId, $newEcId, $oldEcLeaderId, $newEcLeaderId]) as $usr) {
            $names[(int)$usr->id] = $usr->name;
        }
        $n = function ($id) use ($names) { return $names[$id] ?? '-'; };
        LogStudents::logAdd($studentId,
            'Chuyển giao hợp đồng ' . data_get($pre, 'code') . ': EC ' . $n($oldEcId) . ' → ' . $n($newEcId)
            . ', EC leader ' . $n($oldEcLeaderId) . ' → ' . $n($newEcLeaderId)
            . ($transferStudentOwner ? ' (chuyển cả quyền quản lý học sinh)' : ''),
            Auth::user()->id);
    }

    public function addReceipt(Request $request)
    {
        $contract_id = data_get($request, 'contract_id');
        $amount = (int) data_get($request, 'amount');
        $charge_date = data_get($request, 'charge_date', date('Y-m-d'));
        $method = (int) data_get($request, 'method', 0);
        $note = data_get($request, 'note', '');

        if (!$contract_id) {
            return response()->json(['status' => 0, 'message' => 'Vui lòng chọn hợp đồng.'], 422);
        }
        if ($amount <= 0) {
            return response()->json(['status' => 0, 'message' => 'Số tiền thu phải lớn hơn 0.'], 422);
        }

        if (!Auth::user()->canAccessContract($contract_id)) {
            return $this->denyRecordAccess();
        }
        $contract = u::getObject(['id' => $contract_id], 'contracts');
        if (!$contract) {
            return response()->json(['status' => 0, 'message' => 'Không tìm thấy hợp đồng.'], 404);
        }

        $debt_amount = (int) data_get($contract, 'debt_amount');
        if ($amount > $debt_amount) {
            return response()->json([
                'status' => 0,
                'message' => 'Số tiền thu (' . number_format($amount) . ' đ) không được vượt quá số nợ hiện tại (' . number_format($debt_amount) . ' đ).'
            ], 422);
        }

        $tmp_id = u::insertSimpleRow([
            'contract_id' => $contract_id,
            'charge_amount' => $amount,
            'debt_amount' => $debt_amount - $amount,
            'total_charged' => (int) data_get($contract, 'total_charged') + $amount,
            'charge_date' => $charge_date,
            'method' => $method,
            'note' => $note,
            'meta_data' => json_encode($request->input()),
            'created_at' => date('Y-m-d H:i:s'),
            'creator_id' => Auth::user()->id,
            'status' => 0,
        ], 'tmp_payments');

        $receipt_code = 'PT' . str_pad($tmp_id, 6, '0', STR_PAD_LEFT);
        u::updateSimpleRow(['code' => $receipt_code], ['id' => $tmp_id], 'tmp_payments');

        LogStudents::logAdd(
            data_get($contract, 'student_id'),
            'Sale lên phiếu thu ' . $receipt_code . ' số tiền ' . u::formatCurrency($amount) . ' cho hợp đồng ' . data_get($contract, 'code') . ' (Chờ Kế toán duyệt)',
            Auth::user()->id
        );

        return response()->json([
            'status' => 1,
            'message' => "Tạo phiếu thu {$receipt_code} thành công. Phiếu thu đã được chuyển sang Kế toán chờ check duyệt.",
            'receipt_code' => $receipt_code,
            'receipt_id' => $tmp_id,
        ]);
    }

    public function getReceipts(Request $request, $contract_id)
    {
        $contract_id = (int) $contract_id;
        if (!Auth::user()->canAccessContract($contract_id)) {
            return $this->denyRecordAccess();
        }
        $receipts = u::query("SELECT tp.id, tp.code, tp.charge_amount, tp.charge_date, tp.method, tp.note, tp.status, tp.created_at, tp.approved_at,
            (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id=tp.creator_id) AS creator_name,
            (SELECT CONCAT(name,'-',hrm_id) FROM users WHERE id=tp.approver_id) AS approver_name
            FROM tmp_payments AS tp 
            WHERE tp.contract_id = $contract_id 
            ORDER BY tp.id DESC");
        return response()->json($receipts);
    }

    public function print(Request $request,$contract_id)
    {
        $contract_id = (int) $contract_id;
        if (!Auth::user()->canAccessContract($contract_id)) {
            return $this->denyRecordAccess();
        }
        $c = DB::selectOne("SELECT c.*, s.name AS student_name, s.date_of_birth, s.birthday_year_only, s.gender, s.address, s.school, s.school_grade,
                s.gud_name1, s.gud_mobile1, s.gud_email1, s.gud_birth_day1, s.gud_gender1, s.gud_card1,
                s.gud_name2, s.gud_mobile2, s.gud_email2, s.gud_birth_day2, s.gud_gender2,
                (SELECT title FROM jobs WHERE id = s.gud_job1) AS gud_job1_name, (SELECT title FROM jobs WHERE id = s.gud_job2) AS gud_job2_name,
                s.nick, s.lms_id, s.lms_code, s.aspiration, s.note AS student_note,
                (SELECT name FROM sources WHERE id = s.source_id) AS source_name,
                (SELECT name FROM users WHERE id = c.ec_id) AS ec_name, (SELECT hrm_id FROM users WHERE id = c.ec_id) AS ec_code,
                (SELECT name FROM products WHERE id = c.product_id) AS product_name,
                (SELECT code FROM products WHERE id = c.product_id) AS product_code,
                (SELECT name FROM branches WHERE id = c.branch_id) AS branch_name,
                (SELECT cls_name FROM classes WHERE id = c.class_id) AS class_name,
                (SELECT number_of_months FROM tuition_fee WHERE id = COALESCE(c.tuition_fee_id, c.init_tuition_fee_id)) AS number_of_months,
                (SELECT price FROM tuition_fee WHERE id = COALESCE(c.tuition_fee_id, c.init_tuition_fee_id)) AS tuition_fee_price,
                (SELECT cl.cls_name FROM contracts AS ct LEFT JOIN classes AS cl ON cl.id=ct.class_id WHERE ct.student_id=c.student_id AND ct.class_id IS NOT NULL AND ct.id<c.id ORDER BY ct.id DESC LIMIT 1) AS cls_name,
                (SELECT u.name FROM contracts AS ct LEFT JOIN classes AS cl ON cl.id=ct.class_id LEFT JOIN users AS u ON u.id=cl.cm_id WHERE ct.student_id=c.student_id AND ct.class_id IS NOT NULL AND ct.id<c.id ORDER BY ct.id DESC LIMIT 1) AS cm_name,
                (SELECT enrolment_last_date FROM contracts AS ct WHERE ct.student_id=c.student_id AND ct.class_id IS NOT NULL AND ct.id<c.id ORDER BY ct.id DESC LIMIT 1) AS prev_enrolment_last_date
            FROM contracts AS c LEFT JOIN students AS s ON s.id = c.student_id WHERE c.id = ?", [$contract_id]);
        if (!$c) {
            return response()->json(['status' => 0, 'message' => 'Hợp đồng không tồn tại.'], 404);
        }
        $materials = DB::select("SELECT cm.*, m.name AS material_name, m.code AS material_code
            FROM contract_materials AS cm JOIN materials AS m ON m.id = cm.material_id WHERE cm.contract_id = ?", [$contract_id]);
        $dmy = function ($d) { return ($d && substr((string)$d, 0, 4) !== '0000') ? date('d/m/Y', strtotime($d)) : ''; };
        $groupCode = '';
        $resolveGroupCode = function ($pid) {
            foreach (\App\Services\ProductGroup::groups() as $g) {
                if (in_array((int)$pid, \App\Services\ProductGroup::productIds(data_get($g, 'code')), true)) {
                    return data_get($g, 'code');
                }
            }
            return '';
        };
        $groupCode = $resolveGroupCode($c->product_id);

        // Gom tất cả các khoá học trong cùng 1 phiếu đăng ký (HĐ chính + các HĐ con parent_contract_id)
        $courses = [];
        $groupRows = [];
        if (self::hasParentContractCol()) {
            $rootId = !empty($c->parent_contract_id) ? (int)$c->parent_contract_id : (int)$c->id;
            $groupRows = DB::select("SELECT ct.id, ct.code, ct.product_id, ct.total_sessions, ct.summary_sessions,
                    ct.must_charge, ct.init_tuition_fee_amount, ct.total_charged, ct.debt_amount,
                    ct.start_date, ct.end_date, ct.parent_contract_id,
                    (SELECT name FROM products WHERE id = ct.product_id) AS product_name,
                    (SELECT code FROM products WHERE id = ct.product_id) AS product_code,
                    (SELECT number_of_months FROM tuition_fee WHERE id = COALESCE(ct.tuition_fee_id, ct.init_tuition_fee_id)) AS number_of_months,
                    (SELECT price FROM tuition_fee WHERE id = COALESCE(ct.tuition_fee_id, ct.init_tuition_fee_id)) AS tuition_fee_price
                FROM contracts AS ct
                WHERE (ct.id = ? OR ct.parent_contract_id = ?) AND ct.status > 0
                ORDER BY (ct.id = ?) DESC, ct.id ASC", [$rootId, $rootId, $rootId]);
        }
        if (empty($groupRows)) {
            $groupRows = [$c];
        }
        $groupTotals = ['init_tuition_fee_amount' => 0, 'must_charge' => 0, 'total_charged' => 0, 'debt_amount' => 0];
        foreach ($groupRows as $gr) {
            $isGift = (int)($gr->must_charge ?? 0) === 0;
            $initAmt = (int)($gr->init_tuition_fee_amount ?: ($gr->tuition_fee_price ?? 0));
            $groupTotals['init_tuition_fee_amount'] += $initAmt;
            $groupTotals['must_charge'] += (int)($gr->must_charge ?? 0);
            $groupTotals['total_charged'] += (int)($gr->total_charged ?? 0);
            $groupTotals['debt_amount'] += (int)($gr->debt_amount ?? 0);
            $courses[] = [
                'id' => (int)$gr->id,
                'code' => $gr->code ?? '',
                'product_id' => (int)$gr->product_id,
                'product_name' => $gr->product_name ?? '',
                'product_code' => $gr->product_code ?? '',
                'product_group' => $resolveGroupCode($gr->product_id),
                'number_of_months' => $gr->number_of_months ?? '',
                'total_sessions' => (int)($gr->total_sessions ?? 0),
                'start_date' => $dmy($gr->start_date),
                'end_date' => $dmy($gr->end_date),
                'must_charge' => (int)($gr->must_charge ?? 0),
                'is_gift' => $isGift,
            ];
        }
        $dob = $c->date_of_birth ? (!empty($c->birthday_year_only) ? date('Y', strtotime($c->date_of_birth)) : $dmy($c->date_of_birth)) : '';
        $data = [
            'student_name' => $c->student_name ?? '',
            'date_of_birth' => $dob,
            'gender' => $c->gender ? ($c->gender == 'M' ? 'Nam' : 'Nữ') : '',
            'gender_code' => $c->gender ?? '',
            'address' => $c->address ?? '',
            'school' => $c->school ?? '',
            'school_grade' => $c->school_grade ?? '',
            'gud_name1' => $c->gud_name1 ?? '', 'gud_mobile1' => $c->gud_mobile1 ?? '', 'gud_email1' => $c->gud_email1 ?? '',
            'gud_birth_day1' => $dmy($c->gud_birth_day1), 'gud_gender1' => $c->gud_gender1 ?? '', 'gud_job1' => $c->gud_job1_name ?? '',
            'gud_name2' => $c->gud_name2 ?? '', 'gud_mobile2' => $c->gud_mobile2 ?? '', 'gud_email2' => $c->gud_email2 ?? '',
            'gud_birth_day2' => $dmy($c->gud_birth_day2), 'gud_gender2' => $c->gud_gender2 ?? '', 'gud_job2' => $c->gud_job2_name ?? '',
            'note' => $c->note ?? '',
            'aspiration' => $c->aspiration ?? '',
            'source_name' => $c->source_name ?? '',
            'ec_name' => $c->ec_name ?? '',
            'ec_code' => $c->ec_code ?? '',
            'debt_amount' => $c->debt_amount ?? 0,
            'total_charged_text' => u::convert_number_to_words($c->total_charged),
            'total_charged' => $c->total_charged ?? 0,
            'must_charge' => $c->must_charge ?? 0,
            'init_tuition_fee_amount' => $c->init_tuition_fee_amount ?? 0,
            'tuition_receivable' => $c->tuition_receivable ?? $c->must_charge,
            'book_receivable' => $c->book_receivable ?? 0,
            'gift_note' => $c->gift_note ?? '',
            'discounts' => \App\Services\PrintInfo::discountLines($c),
            'materials' => $materials,
            'product_id' => (int)$c->product_id,
            'product_name' => $c->product_name ?? '',
            'product_code' => $c->product_code ?? '',
            'product_group' => $groupCode,
            'number_of_months' => $c->number_of_months ?? '',
            'total_sessions' => (int)($c->total_sessions ?? 0),
            'summary_sessions' => (int)($c->summary_sessions ?? 0),
            'registered_schedule' => self::hasRegisteredSchedule() ? ($c->registered_schedule ?? '') : '',
            'nick' => $c->nick ?? '',
            'lms_id' => $c->lms_id ?? '',
            'lms_code' => $c->lms_code ?? '',
            'code' => $c->code ?? '',
            'branch_name' => $c->branch_name ?? '',
            'class_name' => $c->class_name ?: ($c->cls_name ?? ''),
            'cls_name' => $c->cls_name ?? '',
            'cm_name' => $c->cm_name ?? '',
            'tuition_fee_price' => $c->tuition_fee_price ?? '',
            'enrolment_last_date' => $dmy($c->prev_enrolment_last_date),
            'start_date' => $dmy($c->start_date),
            'end_date' => $dmy($c->end_date),
            'created_at' => $c->created_at ? date('Y-m-d', strtotime($c->created_at)) : date('Y-m-d'),
            'courses' => $courses,
            'group_totals' => $groupTotals,
            'print_info' => \App\Services\PrintInfo::branch($c->branch_id),
        ];
        return response()->json($data);
    }

    public static function exitDepost (Request $request){
        $contract_info = u::getObject(array('id'=>data_get($request, 'contract_id')), 'contracts');
        $active_session = floor(data_get($contract_info, 'total_charged')/500000);
        u::updateSimpleRow(array(
            'status' => 3,
            'summary_sessions' => $active_session, 
            'left_sessions' => $active_session,
            'updated_at'=>date('Y-m-d H:i:s'),
            'updator_id'=>Auth::user()->id,
        ), array('id'=>data_get($request, 'contract_id')), 'contracts');
        LogStudents::logAdd(data_get($contract_info, 'student_id'), 'Quy đổi cọc cho hợp đồng - '.data_get($contract_info, 'code'), Auth::user()->id);
        u::addLogContracts(data_get($contract_info, 'id'));
        return response()->json('ok');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Providers\UtilityServiceProvider as u;

class LogParents extends Model
{
    protected $table = 'crm_parent_logs';
    public static function logAssign($parent_id,$pre_owner_id,$owner_id,$creator_id,$overwrite = false, $branch_id = 0){
        $pre_owner_info = u::first("SELECT name,hrm_id FROM users WHERE id = ".(int)$pre_owner_id);
        $owner_info = u::first("SELECT name,hrm_id FROM users WHERE id = ".(int)$owner_id);
        $branch_info = null;
        if($branch_id){
            $branch_info = u::first("SELECT name FROM branches WHERE id = $branch_id");
        }
        $branch_name = data_get($branch_info, 'name')? data_get($branch_info, 'name').' - ' :'';
        if($overwrite){
            $content = $branch_name."Ghi đè người phụ trách: từ `".data_get($pre_owner_info, 'name')." (".data_get($pre_owner_info, 'hrm_id').")` thành `".data_get($owner_info, 'name')." (".data_get($owner_info, 'hrm_id').")`";
        }else{
            $content = $branch_name."Thay đổi người phụ trách: từ `".data_get($pre_owner_info, 'name')." (".data_get($pre_owner_info, 'hrm_id').")` thành `".data_get($owner_info, 'name')." (".data_get($owner_info, 'hrm_id').")`";
        }
        u::insertSimpleRow(array(
            'parent_id'=>$parent_id,
            'content'=>$content,
            'creator_id'=>$creator_id,
            'created_at'=>date('Y-m-d H:i:s'),
            'status'=> 1
        ),'crm_parent_logs');
    }
    public static function logAssignList($list_parent_info,$owner_id,$creator_id){
        $created_at = date('Y-m-d H:i:s');
        $owner_info = u::first("SELECT name,hrm_id FROM users WHERE id = $owner_id");
        $query = "INSERT INTO crm_parent_logs (`parent_id`,`content`,creator_id,created_at) VALUES ";
        foreach($list_parent_info AS $item){
            $content = "Thay đổi người phụ trách: từ `$item->pre_owner` thành `$owner_info->name ($owner_info->hrm_id)`";
            $query.= "('$item->parent_id','$content','$creator_id','$created_at'),";
        }
        $query = substr($query, 0, -1);
        u::query($query);
    }
    public static function logStatus($parent_id,$pre_status,$status,$creator_id){
        $arr_status = array(
            '1'=>'1. KH mới',
            '2'=>'2. KH Không nghe máy',
            '3'=>'3. KH Thuê bao / Không đúng số',
            '4'=>'4. Không đúng đối tượng / không gần cơ sở',
            '5'=>'5. KH Bận, gọi lại sau',
            '6'=>'6. KH Không có nhu cầu',
            '7'=>'7. KH Tiếp tục chăm sóc (Quan tâm, cần follow)',
            '8'=>'8. KH Hẹn lịch Checkin',
            '9'=>'9. KH Đã đến Checkin',
            '10'=>'10. KH Đã mua gói phí',
            '11'=>'11. KH Đến hạn tái tục',
            '12'=>'12. KH Danh sách đen',
        );
        $content = "Thay đổi trạng thái: từ `".($arr_status[$pre_status] ?? '')."` thành `".($arr_status[$status]??'')."`";
        u::insertSimpleRow(array(
            'parent_id'=>$parent_id,
            'content'=>$content,
            'creator_id'=>$creator_id,
            'created_at'=>date('Y-m-d H:i:s'),
            'status'=> 1
        ),'crm_parent_logs');
    }
    public static function logAdd($parent_id,$content,$creator_id){
        u::insertSimpleRow(array(
            'parent_id'=>$parent_id,
            'content'=>$content,
            'creator_id'=>$creator_id,
            'created_at'=>date('Y-m-d H:i:s'),
            'status'=> 1
        ),'crm_parent_logs');
    }
    public static function logUpdateInfo($pre_parent_info,$data_update,$creator_id){
        $content="Cập nhật thông tin khách hàng: ";
        foreach($data_update AS $key=>$row){
            if($row!=$pre_parent_info->$key){
                if($key=='name'){
                    $content.= "Tên từ `".$pre_parent_info->$key."` thành `".$row."`, ";
                }elseif($key=='email'){
                    $content.= "Emal từ `".$pre_parent_info->$key."` thành `".$row."`, ";
                }elseif($key=='mobile_1'){
                    $content.= "SĐT 1 từ `".$pre_parent_info->$key."` thành `".$row."`, ";
                }elseif($key=='mobile_2'){
                    $content.= "SĐT 2 từ `".$pre_parent_info->$key."` thành `".$row."`, ";
                }elseif($key=='address'){
                    $content.= "Địa chỉ từ `".$pre_parent_info->$key."` thành `".$row."`, ";
                }elseif($key=='province_id'){
                    $pre_province_info = u::first("SELECT name FROM provinces WHERE id =".(int)$pre_parent_info->$key);
                    $province_info = u::first("SELECT name FROM provinces WHERE id =".(int)$row);
                    $text_pre = isset($pre_province_info->name) ? $pre_province_info->name :'';
                    $text_curr = isset($province_info->name) ? $province_info->name :'';
                    $content.= "Tỉnh thành phố từ `".$text_pre."` thành `".$text_curr."`, ";
                }elseif($key=='district_id'){
                    $pre_district_info = u::first("SELECT name FROM districts WHERE id =".(int)$pre_parent_info->$key);
                    $district_info = u::first("SELECT name FROM districts WHERE id =".(int)$row);
                    $text_pre = isset($pre_district_info->name) ? $pre_district_info->name :'';
                    $text_curr = isset($district_info->name) ? $district_info->name :'';
                    $content.= "Quận huyện từ `".$text_pre."` thành `".$text_curr."`, ";
                }elseif($key=='gender'){
                    $content.= "Giới tính từ `".$pre_parent_info->$key."` thành `".$row."`, ";
                }elseif($key=='birthday'){
                    $content.= "Ngày sinh từ `".$pre_parent_info->$key."` thành `".$row."`, ";
                }elseif($key=='job_id'){
                    $pre_job_info = u::first("SELECT title FROM jobs WHERE id =".(int)$pre_parent_info->$key);
                    $job_info = u::first("SELECT title FROM jobs WHERE id =".(int)$row);
                    $text_pre = isset($pre_job_info->title) ? $pre_job_info->title :'';
                    $text_curr = isset($job_info->title) ? $job_info->title :'';
                    $content.= "Nghề nghiệp từ `".$text_pre."` thành `".$text_curr."`, ";
                }elseif($key=='source_id'){
                    $pre_source_info = u::first("SELECT name FROM sources WHERE id =".(int)$pre_parent_info->$key);
                    $source_info = u::first("SELECT name FROM sources WHERE id =".(int)$row);
                    $content.= "Nguồn từ `".$pre_source_info->name."` thành `".$source_info->name."`, ";
                }elseif($key=='source_detail_id'){
                    $pre_source_info = u::first("SELECT name FROM source_detail WHERE id =".(int)$pre_parent_info->$key);
                    $source_info = u::first("SELECT name FROM source_detail WHERE id =".(int)$row);
                    $content.= "Nguồn chi tiết từ `".$pre_source_info->name."` thành `".$source_info->name."`, ";
                }elseif($key=='note'){
                    $content.= "Ghi chú từ `".$pre_parent_info->$key."` thành `".$row."`, ";
                }elseif($key=='branch_id'){
                    $pre_b = u::first("SELECT name FROM branches WHERE id = ".(int)$pre_parent_info->$key);
                    $cur_b = u::first("SELECT name FROM branches WHERE id = ".(int)$row);
                    $content.= "Cơ sở từ `".($pre_b->name ?? '')."` thành `".($cur_b->name ?? '')."`, ";
                }elseif($key=='c2c_mobile'){
                    $content.= "SĐT khách hàng giới thiệu từ `".$pre_parent_info->$key."` thành `".$row."`, ";
                }elseif($key=='owner_id'){
                    $pre_owner_info = u::first("SELECT name,hrm_id FROM users WHERE id = ".(int)$pre_parent_info->$key);
                    $owner_info = u::first("SELECT name,hrm_id FROM users WHERE id = ".(int)$row);
                    $text_pre = isset($pre_owner_info->name) ? "$pre_owner_info->name ($pre_owner_info->hrm_id)" :'';
                    $text_curr = isset($owner_info->name) ? "$owner_info->name ($owner_info->hrm_id)" :'';
                    $content.= "Người phụ trách: từ `$pre_owner_info->name ($pre_owner_info->hrm_id)` thành `$owner_info->name ($owner_info->hrm_id)`, ";
                }
               
            }
        }
        u::insertSimpleRow(array(
            'parent_id'=>$pre_parent_info->id,
            'content'=>$content,
            'creator_id'=>$creator_id,
            'created_at'=>date('Y-m-d H:i:s'),
            'status'=> 1
        ),'crm_parent_logs');
    }
    public static function logUpdateStudentInfo($pre_student_info,$data_update,$creator_id){
        $content="Cập nhật thông tin học sinh (ID - $pre_student_info->id): ";
        foreach($data_update AS $key=>$row){
            if($row!=$pre_student_info->$key){
                if($key=='name'){
                    $content.= "Tên từ `".$pre_student_info->$key."` thành `".$row."`, ";
                }elseif($key=='gender'){
                    $content.= "Giới tính từ `".$pre_student_info->$key."` thành `".$row."`, ";
                }elseif($key=='birthday'){
                    $content.= "Ngày sinh từ `".$pre_student_info->$key."` thành `".$row."`, ";
                }elseif($key=='school_level'){
                    $content.= "Cấp trường từ `".$pre_student_info->$key."` thành `".$row."`, ";
                }elseif($key=='school'){
                    $content.= "Trường học từ `".$pre_student_info->$key."` thành `".$row."`, ";
                }elseif($key=='note'){
                    $content.= "Ghi chú từ `".$pre_student_info->$key."` thành `".$row."`, ";
                }
            }
        }
        u::insertSimpleRow(array(
            'parent_id'=>$pre_student_info->parent_id,
            'content'=>$content,
            'creator_id'=>$creator_id,
            'created_at'=>date('Y-m-d H:i:s'),
            'status'=> 1
        ),'crm_parent_logs');
    }
}

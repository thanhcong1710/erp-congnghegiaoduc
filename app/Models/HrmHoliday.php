<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmHoliday extends Model
{
    const TYPE_OFF = 'off';
    const TYPE_ONLINE = 'online';
    const EMPLOYEE_TYPES = ['fulltime', 'ctv'];

    protected $table = 'hrm_holidays';

    protected $fillable = [
        'name', 'start_date', 'end_date', 'type', 'employee_types', 'note', 'status', 'created_by', 'updated_by'
    ];
}

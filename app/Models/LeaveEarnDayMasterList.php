<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveEarnDayMasterList extends Model
{
   use HasFactory, SoftDeletes;
    protected $table = 'leave_earn_day_master_lists';
    protected $fillable = [
        'days',
        'earn',
        'days_absent',
        'created_by',
        'updated_by',
    ];
}

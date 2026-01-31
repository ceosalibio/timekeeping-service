<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveEarnHourMasterList extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'leave_earn_hour_master_lists';

    protected $fillable = [
        'hours',
        'equivalent_days',
        'created_by',
        'updated_by',
    ];
}

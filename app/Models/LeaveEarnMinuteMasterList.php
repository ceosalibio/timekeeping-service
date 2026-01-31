<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveEarnMinuteMasterList extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'leave_earn_minute_master_lists';

    protected $fillable = [
        'minutes',
        'equivalent_days',
        'created_by',
        'updated_by',
    ];
}

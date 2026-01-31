<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveEarning extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'leave_earnings';

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'operator',
        'earn',
        'date_earned',
        'remarks',
        'status',
        'created_by',
        'updated_by',
    ];

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }
    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'id');
    }
}

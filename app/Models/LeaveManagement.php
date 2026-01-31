<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveManagement extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'leave_managements';

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'date_filed',
        'date_managed',
        'operator',
        'no_of_leaves',
        'earn_id',
        'remarks',
        'status',
        'created_by',
        'updated_by'
    ];

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }
}

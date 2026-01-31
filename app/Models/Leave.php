<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Leave extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'leave_id_group', 
        'employee_id',
        'leave_type_id',
        'date_filed',
        'date_leave',
        'total_days',
        'total_hours',
        'reason',
        'remarks',
        'is_half_day',
        'is_with_pay',
        'status',
        'is_final',
        'approved_by',
        'created_by',
        'updated_by',
    ];

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }
    
    /**
     * Get all attachments for this leave request
     * Using polymorphic relationship where model_type is 'leave'
     */
    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable', 'model_type', 'model_id')
            ->where('model_type', 'leave');
    }
}

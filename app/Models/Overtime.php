<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Overtime extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'date_filed',
        'date_overtime',
        'time_start',
        'time_end',
        'total_hours',
        'payable_hours',
        'is_payable',
        'with_authorization',
        'status',
        'approver',
        'authorization_status',
        'reason',
        'remarks',
        'created_by',
        'updated_by',
    ];
    
    /**
     * Get all attachments for this overtime request
     * Using polymorphic relationship where model_type is 'overtime'
     */
    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable', 'model_type', 'model_id')
            ->where('model_type', 'overtime');
    }
}

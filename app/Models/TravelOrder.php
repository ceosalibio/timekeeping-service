<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class TravelOrder extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'employee_id',
        'date_filed',
        'date_issue',
        'travel_order_no',  
        'date_travel',
        // 'date_end',
        'total_days',
        'total_hours',
        'destination',
        'purpose',
        'remarks',
        'with_authorization',
        'authorization_status',
        'status',
        'approver',
        'remarks',
        // 'attachment',
        // 'attachment_filename',
        // 'attachment_date',
        // 'attachment_uploaded_by',
        'created_by',
        'updated_by',
    ];
    
    /**
     * Get all attachments for this travel order
     * Using polymorphic relationship where model_type is 'travel'
     */
    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable', 'model_type', 'model_id')
            ->where('model_type', 'travel');
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }
}

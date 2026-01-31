<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class OfficialBusiness extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'personal',
        'date_filed',
        'date_ob',
        'time_start',
        'time_end',
        'total_hours',
        'status',
        'approved_by',
        'reason',
        'remarks',
        'attachment',
        'attachement_filename',
        'attachment_date',
        'attachment_uploaded_by',
        'created_by',
        'updated_by',
    ];

    /**
     * Get the employee associated with this official business entry
     */
    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }
}

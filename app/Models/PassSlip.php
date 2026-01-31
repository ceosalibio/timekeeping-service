<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class PassSlip extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'date_filed',
        'date_pass_slip',
        'time_start',
        'time_end',
        'total_hours',
        'status',
        'approved_by',
        'reason',
        'remarks',
        'attachment',
        'attachment_filename',
        'attachment_date',
        'attachment_uploaded_by',
        'created_by',
        'updated_by',
    ];
}

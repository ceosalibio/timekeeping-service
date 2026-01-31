<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompensatoryTimeOffList extends Model
{
    use HasFactory, SoftDeletes;


    protected $fillable = [
        'employee_id',
        'operator',
        'hours',
        'remaining_hours',
        'overtime_id',
        'overtime_id_deduct',
        'cto_id',
        'is_adjustment',
        'reason',
        'remarks',
        'date_expiry',
        'created_by',
        'updated_by',
    ];
}

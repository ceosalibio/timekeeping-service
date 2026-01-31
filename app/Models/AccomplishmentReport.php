<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class AccomplishmentReport extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'time_entry_id',
        'employee_id',
        'schedule_date',
        'report',
        'duration',
    ];
}

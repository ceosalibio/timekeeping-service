<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shift extends Model
{
    /** @use HasFactory<\Database\Factories\ShiftFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'time_in',
        'time_out',
        'is_remote',
        'is_traverse',
        'max_time_in',
        'is_no_break',
        'break_in',
        'break_out',
        'description',
        'min_work_hours',
        'total_days',
        'is_overnight',
        'is_gliding',
        'color',
        'created_by',
        'updated_by',
    ];

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }
}

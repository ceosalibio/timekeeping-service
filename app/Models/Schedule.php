<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    
    /** @use HasFactory<\Database\Factories\ScheduleFactory> */
    use HasFactory, SoftDeletes;
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'shift_id',
        'employee_id',
        'schedule_date',
        'holiday',
        'work_suspended',
        'remarks',
        'created_by',
        'updated_by',
    ];

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function workSuspension()
    {
        return $this->belongsTo(WorkSuspension::class, 'work_suspended', 'id');
    }

    public function holiday()
    {
        return $this->belongsTo(Holiday::class, 'holiday', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }



    /**
     * Get the time entries for the schedule.
     */
       public function dtrCorrections()
    {
        // One schedule can have many corrections (based on date + employee)
        return $this->hasMany(DtrCorrection::class, 'schedule_date', 'schedule_date')
                    ->where('employee_id', $this->employee_id);
    }

    public function timeEntries()
    {
        // One schedule can have many time entries
        return $this->hasMany(TimeEntries::class, 'schedule_id', 'id');
    }

    /** 
     * Get the DTR corrections for the schedule where schedule_date and employee_id match.
     * Using a dynamic query approach to handle the multiple column conditions.
     */
    public function dtrCorrection()
    {
        return DtrCorrection::where('schedule_date', $this->schedule_date)
            ->where('employee_id', $this->employee_id)
            ->first();
    }
}

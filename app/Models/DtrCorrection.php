<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class DtrCorrection extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'dtr_corrections';

    protected $fillable = [
        'employee_id',
        'date_correction',
        'schedule_date',
        'time_in',
        'break_in',
        'break_out',
        'time_out',
        'remarks',
        'reason',
        'is_final',
        'is_absent',
        'status', // e.g., 'pending', 'approved', 'rejected'
        'created_by',
        'updated_by',
    ];

    /**
     * Get the user (employee) associated with this DTR correction
     */
    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }

    /**
     * Get all attachments for this DTR correction
     * Using polymorphic relationship where model_type is 'dtr'
     */
    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable', 'model_type', 'model_id')
            ->where('model_type', 'dtr');
    }

    public function schedule()
    {
        return $this->belongsTo(Schedule::class, 'schedule_date', 'schedule_date')
                    ->whereColumn('dtr_corrections.employee_id', 'schedules.employee_id');
    }

    public function timeEntry()
    {
        return $this->belongsTo(TimeEntries::class, 'schedule_date', 'schedule_date');
    }

    // public function schedule()
    // {
    //     return $this->hasOneThrough(
    //         Schedule::class,
    //         User::class,
    //         'employee_id', // Foreign key on users table
    //         'employee_id',  // Foreign key on schedules table (assuming this links to users)
    //         'employee_id', // Local key on dtr_corrections table
    //         'employee_id'           // Local key on users table
    //     )->where(function ($query) {
    //         // Assuming your schedules table has a date column
    //         if ($this->schedule_date) {
    //             $query->whereDate('schedule_date', $this->schedule_date);
    //         }
    //     });
    // }

    /**
     * Accessor to format the correction_date attribute
     */
    public function getCorrectionDateAttribute($value)
    {
        return Carbon::parse($value)->format('Y-m-d');
    }
}

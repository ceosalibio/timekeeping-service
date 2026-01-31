<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class TimeEntries extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'employee_id',
        'schedule_id',
        'biometric_id',
        'time_in',
        'time_out',
        'break_in',
        'break_out',
        'total_hours',
        'total_days',
        'accomplishment_report',
        'work_suspension_id',
        'overtime_id',
        'cto_id',
        'leave_id',
        'dtr_id',
        'pass_slip_id',
        'official_business_id',
        'travel_order_id',
        'training_id',
        'training_hours',
        'remarks',
        'status',
        'created_by',
        'updated_by',
    ];

    /**
     * Get the employee that owns the time entry.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }

    /**
     * Get the schedule associated with the time entry.
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    /**
     * Get the shift through the schedule.
     */
    public function shift(): HasOneThrough
    {
        return $this->hasOneThrough(
            Shift::class,
            Schedule::class,
            'id',
            'id',
            'schedule_id',
            'shift_id'
        );
    }

    public function dtrCorrection()
    {
      return $this->belongsTo(DtrCorrection::class, 'dtr_id', 'id');
    }

    /**
     * Get the leave associated with the time entry.
     */
    public function leave(): BelongsTo
    {
        return $this->belongsTo(Leave::class, 'leave_id', 'id');
    }

    /**
     * Get the overtime associated with the time entry.
     */
    public function overtime(): BelongsTo
    {
        return $this->belongsTo(Overtime::class, 'overtime_id', 'id');
    }

    public function holiday()
    {
        return $this->hasOneThrough(
            Holiday::class,
            Schedule::class,
            'id', // Foreign key on schedules table
            'holiday_date', // Foreign key on holidays table
            'schedule_id', // Local key on time_entries table
            'schedule_date' // Local key on schedules table
        );
    }

    public function workSuspension()
    {
        return $this->hasOneThrough(
            WorkSuspension::class, // Changed from Holiday to WorkSuspension
            Schedule::class,
            'id', // Foreign key on schedules table
            'date_suspended', // Foreign key on work_suspensions table
            'schedule_id', // Local key on time_entries table
            'schedule_date' // Local key on schedules table
        )->where('is_final', true); // Only get work suspensions where is_final is true
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'on_leave' => 'boolean',
        'is_approved' => 'boolean',
        'with_dtr_corrected' => 'boolean'
    ];
    
    /**
     * Get the time_in attribute with consistent formatting
     */
    public function getTimeInAttribute($value)
    {
        if (!$value) return null;
        
        // Format as Y-m-d H:i:s to ensure consistent display with date and time
        return date('Y-m-d H:i:s', strtotime($value));
    }
    
    /**
     * Get the time_out attribute with consistent formatting
     */
    public function getTimeOutAttribute($value)
    {
        if (!$value) return null;
        
        // Format as Y-m-d H:i:s to ensure consistent display with date and time
        return date('Y-m-d H:i:s', strtotime($value));
    }
    
    /**
     * Get the break_in attribute with consistent formatting
     */
    public function getBreakInAttribute($value)
    {
        if (!$value) return null;
        
        try {
            // Always return time-only format (H:i:s) for break_in
            return date('H:i:s', strtotime($value));
        } catch (\Exception $e) {
            \Log::warning("Failed to format break_in value: $value - " . $e->getMessage());
            return $value;
        }
    }
    
    /**
     * Get the break_out attribute with consistent formatting
     */
    public function getBreakOutAttribute($value)
    {
        if (!$value) return null;
        
        try {
            // Always return time-only format (H:i:s) for break_out
            return date('H:i:s', strtotime($value));
        } catch (\Exception $e) {
            \Log::warning("Failed to format break_out value: $value - " . $e->getMessage());
            return $value;
        }
    }
    
    /**
     * Set the break_in attribute with consistent formatting
     */
    public function setBreakInAttribute($value)
    {
        if (!$value) {
            $this->attributes['break_in'] = null;
            return;
        }
        
        try {
            // Store in time-only format (H:i:s)
            $this->attributes['break_in'] = date('H:i:s', strtotime($value));
        } catch (\Exception $e) {
            \Log::warning("Failed to set break_in value: $value - " . $e->getMessage());
            $this->attributes['break_in'] = $value;
        }
    }
    
    /**
     * Set the break_out attribute with consistent formatting
     */
    public function setBreakOutAttribute($value)
    {
        if (!$value) {
            $this->attributes['break_out'] = null;
            return;
        }
        
        try {
            // Store in time-only format (H:i:s)
            $this->attributes['break_out'] = date('H:i:s', strtotime($value));
        } catch (\Exception $e) {
            \Log::warning("Failed to set break_out value: $value - " . $e->getMessage());
            $this->attributes['break_out'] = $value;
        }
    }
}
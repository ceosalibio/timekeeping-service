<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Biometric extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'biometrics';
    // protected $primaryKey = 'biometric_id';

    protected $fillable = [
        'biometric_id',
        'device_name',
        'device_ip',
        'time',
        'sync_status', // 0 = Not Synced, 1 = Synced
        'created_by',
        'updated_by',
    ];


    /**
     * Get the user (employee) associated with this biometric entry
     */
    public function employee()
    {
        return $this->belongsTo(User::class, 'biometric_id', 'biometric_id');
    }

     /**
     * Define the schedule relationship with a custom constraint
     */
    public function schedule()
    {
        return $this->hasOneThrough(
            Schedule::class,
            User::class,
            'biometric_id', // Foreign key on users table that links to biometrics
            'employee_id',  // Foreign key on schedules table that links to users
            'biometric_id', // Local key on biometrics table
            'employee_id'   // Local key on users table
        );
    }
    
    /**
     * Get the correct schedule for this biometric entry, considering overnight shifts
     */
    public function getCorrectSchedule()
    {
        $biometricDate = Carbon::parse($this->time)->format('Y-m-d');
        $biometricTime = Carbon::parse($this->time);
        $previousDate = Carbon::parse($this->time)->subDay()->format('Y-m-d');
        
        if (!$this->employee) {
            return null;
        }
        
        // Check if there's a schedule for the biometric's date
        $currentDateSchedule = Schedule::where('employee_id', $this->employee->employee_id)
            ->where('schedule_date', $biometricDate)
            ->with('shift')
            ->first();
        
        // Check if there's a previous day's overnight shift
        $previousDateSchedule = Schedule::where('employee_id', $this->employee->employee_id)
            ->where('schedule_date', $previousDate)
            ->whereHas('shift', function($query) {
                $query->where('is_overnight', true);
            })
            ->with('shift')
            ->first();
        
        // If previous day has overnight shift, check if this biometric belongs to it
        if ($previousDateSchedule && $previousDateSchedule->shift && $previousDateSchedule->shift->is_overnight) {
            $prevShiftStart = Carbon::parse($previousDate . ' ' . $previousDateSchedule->shift->time_in);
            $prevShiftEnd = Carbon::parse($previousDate . ' ' . $previousDateSchedule->shift->time_out)->addDay();
            
            // If biometric time is AFTER the previous shift start OR BEFORE the previous shift end (next day)
            // AND the biometric is on the next day, it belongs to previous day's overnight shift
            if ($biometricDate > $previousDate && $biometricTime->lt($prevShiftEnd)) {
                // Double check: only assign if the time is reasonably close to shift end (within 3 hours)
                if ($biometricTime->diffInHours($prevShiftEnd, false) <= 3 && $biometricTime->diffInHours($prevShiftEnd, false) >= -3) {
                    return $previousDateSchedule;
                }
            }
        }
        
        // Otherwise, return the current date's schedule
        if ($currentDateSchedule) {
            return $currentDateSchedule;
        }
        
        return null;
    }

    /**
     * Define the shift relationship through schedule
     */
    public function shift()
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

      /**
     * Determine what type of time entry this biometric represents
     * based on the pattern: first scan = time_in, last scan = time_out, middle scans = breaks
     */
    public function determineTimeEntryType()
    {
        if (!$this->employee) {
            return null;
        }
        
        // Get the correct schedule for this biometric entry
        $schedule = $this->getCorrectSchedule();
        
        if (!$schedule || !$schedule->shift) {
            return null;
        }
        
        $currentDate = Carbon::parse($this->time)->format('Y-m-d');
        $currentTime = Carbon::parse($this->time);
        $shift = $schedule->shift;
        $scheduleDate = $schedule->schedule_date;
        
        // For overnight shifts, check if this biometric entry should belong to the previous day's shift
        if ($shift->is_overnight) {
            // echo "Overnight shift detected.";
            $shiftStartTime = Carbon::parse($scheduleDate . ' ' . $shift->time_in);
            $shiftEndTime = Carbon::parse($scheduleDate . ' ' . $shift->time_out)->addDay(); // Next day
            
            // If current time is before the shift start time and it's the day after schedule date,
            // this is likely the time_out for the previous day's overnight shift
            if ($currentDate > $scheduleDate && $currentTime->lt($shiftStartTime)) {
                // Check if there was an overnight shift on the previous day
                $previousDate = Carbon::parse($currentDate)->subDay()->format('Y-m-d');
                $previousSchedule = \App\Models\Schedule::whereHas('employee', function($q) {
                    $q->where('biometric_id', $this->biometric_id);
                })
                ->where('schedule_date', $previousDate)
                ->with('shift')
                ->first();
                
                if ($previousSchedule && $previousSchedule->shift && $previousSchedule->shift->is_overnight) {
                    // This entry belongs to the previous day's overnight shift
                    // Get all entries for the previous day's shift
                    $allEntries = Biometric::where('biometric_id', $this->biometric_id)
                        ->where(function($query) use ($previousDate, $currentDate) {
                            $query->whereDate('time', $previousDate)
                                  ->orWhereDate('time', $currentDate);
                        })
                        ->orderBy('time')
                        ->get();
                    
                    if ($allEntries->isEmpty()) {
                        return 'unknown';
                    }
                    
                    // For overnight shifts spanning two dates, the last entry is time_out
                    $lastEntry = $allEntries->last();
                    if ($this->id == $lastEntry->id) {
                        return 'time_out';
                    }
                    
                    // Handle break logic for overnight shifts
                    $firstEntry = $allEntries->first();
                    if ($this->id == $firstEntry->id) {
                        return 'time_in';
                    }
                    
                    return $this->determineBreakType($allEntries, $firstEntry, $lastEntry, $shift, $previousDate);
                }
            }
        }
        
        // Standard logic for non-overnight shifts or entries on the schedule date
        // Get all biometric entries for this employee on this date, ordered by time
        $allEntries = Biometric::where('biometric_id', $this->biometric_id)
            ->whereDate('time', $currentDate)
            ->orderBy('time')
            ->get();
            
        if ($allEntries->isEmpty()) {
            return 'unknown';
        }
        
        // Get the first and last entries
        $firstEntry = $allEntries->first();
        $lastEntry = $allEntries->last();
        
        // If this is the first entry of the day
        if ($this->id == $firstEntry->id) {
            return 'time_in';
        }
        
        // If this is the last entry of the day
        if ($this->id == $lastEntry->id) {
            return 'time_out';
        }
        
        // Handle middle entries - find the ones closest to scheduled break times
        $breakIn = $shift->break_in ? Carbon::parse($currentDate . ' ' . $shift->break_in) : null;
        $breakOut = $shift->break_out ? Carbon::parse($currentDate . ' ' . $shift->break_out) : null;
        
        // Check if shift is marked as no break
        if ($shift->is_no_break) {
            // If this is a no-break shift, don't assign break_in or break_out
            return 'unknown';
        }
        
        // Only process middle entries if the shift has breaks defined
        if ($shift->break_in && $shift->break_out) {
            // Get all entries that are not the first or last
            $middleEntries = $allEntries->filter(function($entry) use ($firstEntry, $lastEntry) {
                return $entry->id != $firstEntry->id && $entry->id != $lastEntry->id;
            });
            
            if ($middleEntries->isEmpty()) {
                return 'unknown';
            }
            
            // Find closest entry to break_in
            $closestToBreakIn = null;
            $minDiffBreakIn = PHP_INT_MAX;
            
            // Find closest entry to break_out
            $closestToBreakOut = null;
            $minDiffBreakOut = PHP_INT_MAX;
            
            foreach ($middleEntries as $entry) {
                $entryTime = Carbon::parse($entry->time);
                
                // Check if closer to break_in
                $diffToBreakIn = abs($entryTime->diffInMinutes($breakIn));
                if ($diffToBreakIn < $minDiffBreakIn) {
                    $minDiffBreakIn = $diffToBreakIn;
                    $closestToBreakIn = $entry;
                }
                
                // Check if closer to break_out
                $diffToBreakOut = abs($entryTime->diffInMinutes($breakOut));
                if ($diffToBreakOut < $minDiffBreakOut) {
                    $minDiffBreakOut = $diffToBreakOut;
                    $closestToBreakOut = $entry;
                }
            }
            
            // Ensure we don't assign the same scan to both break_in and break_out
            // If that happened, assign the earlier one to break_in and the later one to break_out
            if ($closestToBreakIn && $closestToBreakOut && $closestToBreakIn->id == $closestToBreakOut->id) {
                // Find the second closest entry for break_out
                $secondClosestBreakOut = null;
                $secondMinDiffBreakOut = PHP_INT_MAX;
                
                foreach ($middleEntries as $entry) {
                    // Skip the one already assigned to break_in
                    if ($entry->id == $closestToBreakIn->id) {
                        continue;
                    }
                    
                    $entryTime = Carbon::parse($entry->time);
                    $diffToBreakOut = abs($entryTime->diffInMinutes($breakOut));
                    
                    if ($diffToBreakOut < $secondMinDiffBreakOut) {
                        $secondMinDiffBreakOut = $diffToBreakOut;
                        $secondClosestBreakOut = $entry;
                    }
                }
                
                // If we found a second closest, use that for break_out
                if ($secondClosestBreakOut) {
                    $closestToBreakOut = $secondClosestBreakOut;
                }
            }
            
            // Now determine if this specific entry is break_in or break_out
            if ($closestToBreakIn && $this->id == $closestToBreakIn->id) {
                return 'break_in';
            }
            
            if ($closestToBreakOut && $this->id == $closestToBreakOut->id) {
                return 'break_out';
            }
        }
        
        // If this entry wasn't identified as any specific type
        return 'unknown';
    }
    
    /**
     * Helper method to determine break type for middle entries
     */
    private function determineBreakType($allEntries, $firstEntry, $lastEntry, $shift, $dateReference)
    {
        // Handle middle entries - find the ones closest to scheduled break times
        $breakIn = $shift->break_in ? Carbon::parse($dateReference . ' ' . $shift->break_in) : null;
        $breakOut = $shift->break_out ? Carbon::parse($dateReference . ' ' . $shift->break_out) : null;
        
        // Check if shift is marked as no break
        if ($shift->is_no_break) {
            return 'unknown';
        }
        
        // Only process middle entries if the shift has breaks defined
        if ($shift->break_in && $shift->break_out) {
            // Get all entries that are not the first or last
            $middleEntries = $allEntries->filter(function($entry) use ($firstEntry, $lastEntry) {
                return $entry->id != $firstEntry->id && $entry->id != $lastEntry->id;
            });
            
            if ($middleEntries->isEmpty()) {
                return 'unknown';
            }
            
            // Find closest entry to break_in
            $closestToBreakIn = null;
            $minDiffBreakIn = PHP_INT_MAX;
            
            // Find closest entry to break_out
            $closestToBreakOut = null;
            $minDiffBreakOut = PHP_INT_MAX;
            
            foreach ($middleEntries as $entry) {
                $entryTime = Carbon::parse($entry->time);
                
                // Check if closer to break_in
                $diffToBreakIn = abs($entryTime->diffInMinutes($breakIn));
                if ($diffToBreakIn < $minDiffBreakIn) {
                    $minDiffBreakIn = $diffToBreakIn;
                    $closestToBreakIn = $entry;
                }
                
                // Check if closer to break_out
                $diffToBreakOut = abs($entryTime->diffInMinutes($breakOut));
                if ($diffToBreakOut < $minDiffBreakOut) {
                    $minDiffBreakOut = $diffToBreakOut;
                    $closestToBreakOut = $entry;
                }
            }
            
            // Ensure we don't assign the same scan to both break_in and break_out
            if ($closestToBreakIn && $closestToBreakOut && $closestToBreakIn->id == $closestToBreakOut->id) {
                // Find the second closest entry for break_out
                $secondClosestBreakOut = null;
                $secondMinDiffBreakOut = PHP_INT_MAX;
                
                foreach ($middleEntries as $entry) {
                    if ($entry->id == $closestToBreakIn->id) {
                        continue;
                    }
                    
                    $entryTime = Carbon::parse($entry->time);
                    $diffToBreakOut = abs($entryTime->diffInMinutes($breakOut));
                    
                    if ($diffToBreakOut < $secondMinDiffBreakOut) {
                        $secondMinDiffBreakOut = $diffToBreakOut;
                        $secondClosestBreakOut = $entry;
                    }
                }
                
                if ($secondClosestBreakOut) {
                    $closestToBreakOut = $secondClosestBreakOut;
                }
            }
            
            // Now determine if this specific entry is break_in or break_out
            if ($closestToBreakIn && $this->id == $closestToBreakIn->id) {
                return 'break_in';
            }
            
            if ($closestToBreakOut && $this->id == $closestToBreakOut->id) {
                return 'break_out';
            }
        }
        
        return 'unknown';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class HolidayWork extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'holiday_works';

    protected $fillable = [
        'employee_id',
        'holiday_date',
        'date_filed',
        'reason',
        'remarks',
        'approver',
        'status', // e.g., 'pending', 'approved', 'rejected'
        'created_by',
        'updated_by',
    ];

    /**
     * Get the user (employee) associated with this holiday work entry
     */
    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id', 'employee_id');
    }

    public function holiday()
    {
        return $this->belongsTo(Holiday::class, 'holiday_date', 'holiday_date');
    }
}

    

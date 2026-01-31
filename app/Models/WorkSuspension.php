<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;   

class WorkSuspension extends Model
{
    /** @use HasFactory<\Database\Factories\WorkSuspensionFactory> */
    use HasFactory, SoftDeletes;
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'date_suspended',
        'time_suspended',
        'is_whole_day',
        'is_final',
        'created_by',
        'updated_by',
    ];

    // public function schedule()
    // {
    //     return $this->hasMany(Schedule::class, 'work_suspended');
    // }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Attachment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'model_type',
        'model_id',
        'attachment',
        'attachment_filename',
        'attachment_date',
        'attachment_uploaded_by',
        'created_by',
        'updated_by',
    ];

    /**
     * Get the parent attachable model (leave, travel order, etc.)
     */
    public function attachable()
    {
        // Map model_type values to their corresponding model classes
        $morphMap = [
            'dtr' => \App\Models\DtrCorrection::class,
            'overtime' => \App\Models\Overtime::class,
            'leave' => \App\Models\LeaveCard::class,
            // Add other mappings as needed
        ];
        
        // Get the model type from the current instance
        $modelType = $this->model_type;
        
        // If we have a mapping for this model type, use the corresponding model class
        if (isset($morphMap[$modelType])) {
            $modelClass = $morphMap[$modelType];
            return $modelClass::find($this->model_id);
        }
        
        // Fall back to standard morphTo behavior
        return $this->morphTo('attachable', 'model_type', 'model_id');
    }
}

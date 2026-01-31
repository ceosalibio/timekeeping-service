<?php

namespace App\Services;

use App\Models\AuditTrail;
use Illuminate\Support\Facades\Auth;

class AuditTrailService
{
    /**
     * Log an event to the audit trail
     *
     * @param string $event Event type (created, updated, deleted)
     * @param string $module The model/entity being affected
     * @param string|null $description Human-readable description of the action
     * @param array|null $oldValues Previous values before the event
     * @param array|null $newValues New values after the event
     * @param string|null $employeeId Optional employee ID (defaults to authenticated user)
     * @return AuditTrail
     */
    public function log(
        string $event,
        string $module,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $employeeId = null
    ): AuditTrail {
        // $currentUser = Auth::id() ?? 'system';
        
        return AuditTrail::create([
            // 'employee_id' => $employeeId ?? $currentUser,
            'employee_id' => 'test', // Temporary hardcoded value
            'event' => $event,
            'module' => $module,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'created_by' => 'test', // Temporary hardcoded value
            'updated_by' => 'test', // Temporary hardcoded value
        ]);
    }

    /**
     * Get audit trail records for a specific module
     *
     * @param string $module
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAuditTrailForModule(string $module)
    {
        return AuditTrail::where('module', $module)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get audit trail records for a specific employee
     *
     * @param string $employeeId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAuditTrailForEmployee(string $employeeId)
    {
        return AuditTrail::where('employee_id', $employeeId)
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
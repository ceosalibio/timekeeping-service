<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\ApiKeyMiddleware;
use App\Http\Controllers\v1\ShiftController;
use App\Http\Controllers\v1\ScheduleController;
use App\Http\Controllers\v1\HolidayController;
use App\Http\Controllers\v1\HolidayWorkController;
use App\Http\Controllers\v1\WorkSuspensionController;
use App\Http\Controllers\v1\TimeEntriesController;
use App\Http\Controllers\v1\WFHController;
use App\Http\Controllers\v1\AccomplishmentReportController;
use App\Http\Controllers\v1\OvertimeController;
use App\Http\Controllers\v1\OvertimeAuthorityController;
use App\Http\Controllers\v1\BiometricController;
use App\Http\Controllers\v1\DtrController;
use App\Http\Controllers\v1\CompensatoryTimeOffController;
use App\Http\Controllers\v1\LeaveController;
use App\Http\Controllers\v1\LeaveManagementController;
use App\Http\Controllers\v1\LeaveEarnController;
use App\Http\Controllers\v1\OfficialBusinessController;
use App\Http\Controllers\v1\TravelOrderController;
use App\Http\Controllers\v1\TravelOrderAuthorityController;


// Route::get('/ping', fn () => response()->json(['message' => 'pong']));
// Route::get('/hello', function () {
//     return response()->json(['message' => 'Hello World']);
// });

Route::prefix('v1')->middleware([ApiKeyMiddleware::class])->group(function () {
    // shift management
    Route::apiResource('shifts', ShiftController::class);
    // schedule management
    Route::apiResource('schedules', ScheduleController::class);
    Route::post('schedules/create_update_single', [ScheduleController::class, 'createUpdateSingleSchedule']);
    // holiday management
    Route::apiResource('holidays', HolidayController::class);
    Route::apiResource('holiday_works', HolidayWorkController::class);
    // work suspension management
    Route::apiResource('work_suspension', WorkSuspensionController::class);
    Route::post('approval/work_suspension', [WorkSuspensionController::class, 'approval']);
    // time entries management
    Route::apiResource('time_entries', TimeEntriesController::class);
    Route::get('attendance/summary', [TimeEntriesController::class, 'attendanceSummary']);
    Route::get('tardiness/report', [TimeEntriesController::class, 'generateTardinessReport']);
    Route::get('undertime/report', [TimeEntriesController::class, 'generateUndertimeReport']);
    Route::get('dtr_correction/report', [TimeEntriesController::class, 'generateDtrCorrectionReport']);
    Route::get('absences/report', [TimeEntriesController::class, 'generateAbsencesReport']);
    Route::get('perfect_attendance/report', [TimeEntriesController::class, 'generatePerfectAttendanceReport']);
    Route::get('online_attendance/report', [TimeEntriesController::class, 'generateOnlineAttendanceReport']);
    Route::get('issue_tracker/report', [TimeEntriesController::class, 'generateIssueTrackerReport']);
    // Route::get('payroll_summary/report', [TimeEntriesController::class, 'generatePayrollSummaryReport']);
    Route::post('training_entries', [TimeEntriesController::class, 'storeTrainingEntries']);
    // work from home management
    Route::apiResource('work_from_home', WFHController::class);
    Route::post('work_from_home/time_in', [WFHController::class, 'timeIn']);
    Route::post('work_from_home/break_in', [WFHController::class, 'breakIn']);
    Route::post('work_from_home/break_out', [WFHController::class, 'breakOut']);
    Route::post('work_from_home/time_out', [WFHController::class, 'timeOut']);
    // accomplishment report management
    Route::apiResource('accomplishments_report', AccomplishmentReportController::class);
    // biometric management
    Route::apiResource('biometrics', BiometricController::class);
    Route::post('biometrics/updateUnsynced', [BiometricController::class, 'updateUnsyncedRecords']);
    // DTR Filing management
    Route::apiResource('dtr', DtrController::class);
    Route::post('filing/dtr', [DtrController::class, 'store']);
    Route::put('filing/dtr/{id}', [DtrController::class, 'update']);
    Route::put('filing_approval/dtr/{id}', [DtrController::class, 'update']);
    // DTR review abd finalizeing management
    Route::get('view_record/dtr', [DtrController::class, 'getDtrByEmployeeAndMonth']);
    Route::get('csc/dtr', [DtrController::class, 'cscDtrForm']);
    Route::post('finalize/dtr', [DtrController::class, 'finalizeDtr']);
    Route::post('isAbsence/dtr', [DtrController::class, 'markAsAbsence']);

    Route::get('cs_download/dtr', [DtrController::class, 'cscDtrDownload']); //for dev purpose only
    // Route::post('approval/dtr', [DtrController::class, 'approval']);
    // Overtime management
    Route::apiResource('overtime', OvertimeController::class);
    Route::post('approval/overtime', [OvertimeController::class, 'approval']);
    Route::post('payable/overtime', [OvertimeController::class, 'markAsPayable']);
    // Overtime Authority management
    Route::apiResource('filing_authority/overtime', OvertimeAuthorityController::class);
    Route::post('approval/filing_authority/overtime', [OvertimeAuthorityController::class, 'approval']);
    // Compensatory Time Off management
    Route::apiResource('cto', CompensatoryTimeOffController::class);
    Route::post('approval/cto', [CompensatoryTimeOffController::class, 'approval']);
    Route::post('operator_update/cto', [CompensatoryTimeOffController::class, 'operatorUpdate']);
    Route::get('available_hours/cto', [CompensatoryTimeOffController::class, 'getAvailableCtoHours']);
    // leave management
    Route::apiResource('filing/leave', LeaveController::class);
    Route::post('approval/leave', [LeaveController::class, 'approvalLeave']);
    Route::apiResource('leave_management', LeaveManagementController::class);
    Route::get('card/leave_management', [LeaveManagementController::class, 'getLeaveCardByEmployee']);
    Route::get('balance_history/leave_management', [LeaveManagementController::class, 'getLeaveBalancesByEmployee']);
    Route::apiResource('leave_earn', LeaveEarnController::class);
    Route::post('adjustment/leave_earn', [LeaveEarnController::class, 'adjustment']);
    // official business management
    Route::apiResource('official_business', OfficialBusinessController::class);
    Route::post('approval/official_business', [OfficialBusinessController::class, 'approval']);
    // travel order management
    Route::apiResource('travel_order', TravelOrderController::class);
    Route::post('approval/travel_order', [TravelOrderController::class, 'approval']);
    // travel order authority management
    Route::apiResource('filing_authority/travel_order', TravelOrderAuthorityController::class);
    Route::post('approval/filing_authority/travel_order', [TravelOrderAuthorityController::class, 'approval']);

});
Route::prefix('v1')->group(function () {
    Route::get('payroll_summary/report', [TimeEntriesController::class, 'generatePayrollSummaryReport']);
});
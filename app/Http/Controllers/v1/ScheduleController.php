<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ScheduleService;
use App\Traits\APIResponse;
use App\Http\Requests\StoreScheduleRequest;

class ScheduleController extends Controller
{   
    use APIResponse;
    protected ScheduleService $scheduleService;

    /**
     * Constructor for ScheduleController
     * Injects ScheduleService dependency for handling schedule-related operations
     * 
     * @param ScheduleService $scheduleService Service class for schedule operations
     */
    public function __construct(ScheduleService $scheduleService)
    {
        $this->scheduleService = $scheduleService;
    }

    /**
     * Retrieves all schedules from the database with filters
     * GET /api/v1/schedules?start_date=2023-09-27&end_date=2023-10-27&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered schedules
     */
    public function index(Request $request)
    {
        try {
            $schedules = $this->scheduleService->getAllSchedules($request->all());
            return $this->sendResponse($schedules, 'Schedules retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving schedules: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific schedule by ID
     * GET /api/v1/schedules/{id}
     * 
     * @param int $id The ID of the schedule to retrieve
     * @return \Illuminate\Http\JsonResponse Single schedule data
     */
    public function show($id)
    {
        try {
            $schedule = $this->scheduleService->findScheduleById($id);
            if (!$schedule) {
                return $this->sendError('Schedule not found', null, 404);
            }
            return $this->sendResponse($schedule, 'Schedule retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving schedule: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Creates a new schedule record
     * POST /api/v1/schedules
     * 
     * @param StoreScheduleRequest $request Contains validated schedule data
     * @return \Illuminate\Http\JsonResponse Newly created schedule data
     */
    public function store(Request $request)
    {
     
        try {
            $schedule = $this->scheduleService->createSchedule($request->all());
            return $this->sendResponse($schedule, 'Schedule created successfully', 201);
        } catch (\Throwable $th) {
            \Log::error('Error creating schedule: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Updates an existing schedule record
     * PUT/PATCH /api/v1/schedules/{id}
     * 
     * @param StoreScheduleRequest $request Contains validated schedule data
     * @param int $id The ID of the schedule to update
     * @return \Illuminate\Http\JsonResponse Updated schedule data
     */
    public function update(Request $request, $id)
    {
        try {
            $schedule = $this->scheduleService->updateSchedule($id, $request->all());
            if (!$schedule) {
                return $this->sendError('Schedule not found', null, 404);
            }
            return $this->sendResponse($schedule, 'Schedule updated successfully');
        } catch (\Throwable $th) {
            \Log::error('Error updating schedule: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Deletes a schedule record
     * DELETE /api/v1/schedules/{id}
     * 
     * @param int $id The ID of the schedule to delete
     * @return \Illuminate\Http\JsonResponse Success message
     */
    public function destroy($id)
    {
        try {
            if (!$this->scheduleService->deleteSchedule($id)) {
                return $this->sendError('Schedule not found', null, 404);
            }
            return $this->sendResponse(null, 'Schedule deleted successfully');
        } catch (\Throwable $th) {
            \Log::error('Error deleting schedule: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
    // Batch create or update schedules
    /**
     * Create or update single schedule
     * POST /api/v1/schedules/batch
     * @param Request $request Contains array of schedule data
     * @return \Illuminate\Http\JsonResponse Result of batch operation
     */
    public function createUpdateSingleSchedule(Request $request)
    {
        try {
            $result = $this->scheduleService->createUpdateSingleSchedule($request->all());
            return $this->sendResponse($result, 'Schedules processed successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error processing schedules: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}
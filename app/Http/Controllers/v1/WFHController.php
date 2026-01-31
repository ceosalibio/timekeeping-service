<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\WFHService;
use App\Services\TimeEntriesService;
use App\Traits\APIResponse;

class WFHController extends Controller
{
    use APIResponse;
    protected WFHService $wfhService;
    protected TimeEntriesService $timeEntriesService;


    /**
     * Constructor for WFHController
     * Injects WFHService dependency for handling work-from-home related operations
     * 
     * @param WFHService $wfhService Service class for WFH operations
     */
    public function __construct(WFHService $wfhService, TimeEntriesService $timeEntriesService)
    {
        $this->wfhService = $wfhService;
        $this->timeEntriesService = $timeEntriesService;
    }

    /**
     * Retrieves all work-from-home entries from the database with filters
     * GET /api/v1/work_from_home?date=2023-10-01&employee_id=123&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered WFH entries
     */
    public function index(Request $request)
    {
        try {
            $wfhEntries = $this->wfhService->getAllWFHEntries($request->all());
            return $this->sendResponse($wfhEntries, 'Work-from-home entries retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving WFH entries: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific work-from-home entry by ID
     * GET /api/v1/work_from_home/{id}
     * 
     * @param int $id The ID of the WFH entry to retrieve
     * @return \Illuminate\Http\JsonResponse Single WFH entry data
     */
    public function show($id)
    {
        try {
            $timeEntry = $this->timeEntriesService->findTimeEntryById($id);
            if (!$timeEntry) {
                return $this->sendError('Work-from-home not found', null, 404);
            }
            return $this->sendResponse($timeEntry, 'Work-from-home retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving Work-from-home: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }


     /**
     * Updates an existing time entry
     * PUT /api/v1/time_entries/{id}
     * 
     * @param Request $request Contains updated time entry data
     * @param int $id The ID of the time entry to update
     * @return \Illuminate\Http\JsonResponse Updated time entry data
     */
    public function update(Request $request, $id)
    {
        try {
            $timeEntry = $this->timeEntriesService->updateTimeEntry($id, $request->all());
            return $this->sendResponse($timeEntry, 'Accomplishment report updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating time entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Records time-in for a work-from-home entry
     * POST /api/v1/work_from_home/time_in
     * 
     * @param Request $request Contains time-in data
     * @return \Illuminate\Http\JsonResponse Newly created WFH time-in entry
     */    public function timeIn(Request $request)
    {
        try {
            $request->merge(['time_in' => true]);
            $timeEntry = $this->wfhService->createTimeEntry($request->all());
            return $this->sendResponse($timeEntry, 'Time-in recorded successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error recording time-in: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }

        return $this->sendError('Unexpected error occurred', null, 500);
    }

    /**
     * Records break-in for a work-from-home entry
     * POST /api/v1/work_from_home/break_in
     * 
     * @param Request $request Contains break-in data
     * @return \Illuminate\Http\JsonResponse Updated WFH entry with break-in time
     */    public function breakIn(Request $request)
    {
        try {
            $request->merge(['break_in' => true]);
            $timeEntry = $this->wfhService->createTimeEntry($request->all());
            return $this->sendResponse($timeEntry, 'Break-in recorded successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error recording break-in: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }   
        return $this->sendError('Unexpected error occurred', null, 500);
    }

    /**
     * Records break-out for a work-from-home entry
     * POST /api/v1/work_from_home/break_out
     * 
     * @param Request $request Contains break-out data
     * @return \Illuminate\Http\JsonResponse Updated WFH entry with break-out time
     */    public function breakOut(Request $request)
    {
        try {
            $request->merge(['break_out' => true]);
            $timeEntry = $this->wfhService->createTimeEntry($request->all());
            return $this->sendResponse($timeEntry, 'Break-out recorded successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error recording break-out: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }   
        return $this->sendError('Unexpected error occurred', null, 500);
    }

    /**
     * Records time-out for a work-from-home entry
     * POST /api/v1/work_from_home/time_out
     * 
     * @param Request $request Contains time-out data
     * @return \Illuminate\Http\JsonResponse Updated WFH entry with time-out time
     */    public function timeOut(Request $request)
    {
        try {
            $request->merge(['time_out' => true]);
            $timeEntry = $this->wfhService->createTimeEntry($request->all());
            return $this->sendResponse($timeEntry, 'Time-out recorded successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error recording time-out: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }   
        return $this->sendError('Unexpected error occurred', null, 500);
    }
}

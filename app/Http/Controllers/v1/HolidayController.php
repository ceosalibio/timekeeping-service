<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\HolidayService;
use App\Traits\APIResponse;

class HolidayController extends Controller
{
    protected HolidayService $holidayService;
    use APIResponse;

    public function __construct(HolidayService $holidayService)
    {
        $this->holidayService = $holidayService;
    }

    /**
     * Display a listing of the resource.
     * GET /api/v1/holidays?year=2023&page=1&limit=10
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */

    public function index(Request $request)
    {
        try {
            $holidays = $this->holidayService->getAllHolidays($request->all());
            return $this->sendResponse($holidays, 'Holidays retrieved successfully');
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
    
    /**
     * Display the specified resource.
     * GET /api/v1/holidays/{id}
     * @param  int  $id
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function show(int $id)
    {
        try {
            $holiday = $this->holidayService->findHolidayById($id);
            return $this->sendResponse($holiday, 'Holiday retrieved successfully');
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/v1/holidays
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function store(Request $request)
    {
        try {
            $holiday = $this->holidayService->createHoliday($request->all());
            return $this->sendResponse($holiday, 'Holiday created successfully', 201);
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Update the specified resource in storage.
     * PUT /api/v1/holidays/{id}
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function update(Request $request, int $id)
    {
        try {
            $holiday = $this->holidayService->updateHoliday($id, $request->all());
            return $this->sendResponse($holiday, 'Holiday updated successfully');
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/v1/holidays/{id}
     * @param  int  $id
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function destroy(int $id)
    {
        try {
            $deleted = $this->holidayService->deleteHoliday($id);
            return $this->sendResponse(['deleted' => $deleted], 'Holiday deleted successfully');
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}
?>
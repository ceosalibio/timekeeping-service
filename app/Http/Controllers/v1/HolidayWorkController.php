<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\HolidayWorkService;
use App\Traits\APIResponse;

class HolidayWorkController extends Controller
{
    protected HolidayWorkService $holidayWorkService;
    use APIResponse;

    public function __construct(HolidayWorkService $holidayWorkService)
    {
        $this->holidayWorkService = $holidayWorkService;
    }

    public function index(Request $request)
    {
        try {
            $holidayWorks = $this->holidayWorkService->getAllHolidayWorks($request->all());
            return $this->sendResponse($holidayWorks, 'Holiday works retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    public function show($id)
    {
        try {
            $holidayWork = $this->holidayWorkService->findHolidayWorkById($id);
            return $this->sendResponse($holidayWork, 'Holiday work retrieved successfully');
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    public function store(Request $request)
    {
        try {
            $data = $request->all();
            $createdBy = $request->user()->id ?? 'system';
            if (isset($data['employees']) && is_array($data['employees'])) {
                $holidayWorks = $this->holidayWorkService->createHolidayWork($data, $createdBy);
                return $this->sendResponse($holidayWorks, 'Holiday works created successfully');
            } else {
                $holidayWork = $this->holidayWorkService->createHolidayWork($data, $createdBy);
                return $this->sendResponse($holidayWork, 'Holiday work created successfully');
            }
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    public function update(Request $request, int $id)
    {
        try {
            $data = $request->all();
            $updated = $this->holidayWorkService->updateHolidayWork($id, $data);
            if ($updated) {
                return $this->sendResponse($updated, 'Holiday work updated successfully');
            } else {
                return $this->sendError('Holiday work not found', null, 404);
            }
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    public function destroy($id)
    {
        try {
            $deleted = $this->holidayWorkService->deleteHolidayWork($id);
            if ($deleted) {
                return $this->sendResponse(null, 'Holiday work deleted successfully');
            } else {
                return $this->sendError('Holiday work not found', null, 404);
            }
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}

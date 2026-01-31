<?php
namespace App\Repositories;
use App\Models\TravelOrder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Helpers\QueryHelper;

class TravelOrderRepository
{
    // travel order authority
    /**
     * Get filtered and paginated travel orders.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredTravelOrderAuthority(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = TravelOrder::query()->with(['employee']);

        $fields = [
            'employee_id' => 'string',
            'date_issue' => 'date',
            'travel_order_no' => 'string',
            'date_filed' => 'date',
            'date_travel' => 'date',
            'destination' => 'string',
            'purpose' => 'string',
            'authorization_status' => 'string',
            'remarks' => 'string'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);
        $query->where('with_authorization', true);
         $query->orderBy('date_issue', 'asc');
        if($perPage){;
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }


    /**
     * Get filtered and paginated travel orders w/ or without authorization.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredTravelOrder(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = TravelOrder::query()->with(['employee']);

        $fields = [
            'employee_id' => 'string',
            'date_issue' => 'date',
            'travel_order_no' => 'string',
           'date_filed' => 'date',
            'date_travel' => 'date',
            'destination' => 'string',
            'purpose' => 'string',
            'authorization_status' => 'string',
            'remarks' => 'string'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);
        $query->orderBy('date_issue', 'asc');
        if($perPage){
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }   
    }

    /**
     * Create a new travel order entry.
     *
     * @param array $data
     * @return TravelOrder
     */
    public function createTravelOrder(array $data): TravelOrder
    {
        return TravelOrder::updateOrCreate([
            'employee_id' => $data['employee_id'],
            'date_travel' => $data['date_travel'],
        ], $data);
    }

    /**
     * Update an existing travel order entry.
     *
     * @param int $id
     * @param array $data
     * @return TravelOrder|null
     */
    public function updateTravelOrder(int $id, array $data): ?TravelOrder
    {
        $travelOrder = TravelOrder::find($id);
        if ($travelOrder) {
            $travelOrder->update($data);
            return $travelOrder;
        }
        return null;
    }

    /**
     * Find a travel order entry by its ID.
     *
     * @param int $id
     * @return TravelOrder|null
     */
    public function findTravelOrderById(int $id): ?TravelOrder
    {
        return TravelOrder::query()->with(['employee'])->find($id);
    }

    /**
     * Delete a travel order entry by its ID.
     *
     * @param int $id
     * @return bool
     */
    public function deleteTravelOrder(int $id): bool
    {
        $travelOrder = TravelOrder::find($id);
        if ($travelOrder) {
            $travelOrder->delete();
            return true;
        }
        return false;
    }
}

<?php 
namespace App\Repositories;
use App\Models\Biometric;
use App\Models\User;    
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Helpers\QueryHelper;
use Illuminate\Database\Eloquent\Collection;

class BiometricRepository 
{
   
    /**
     * Get all biometric entries with optional filters
     *
     * @param array $filters Associative array of filters
     * @return LengthAwarePaginator Paginated list of biometric entries
     */
    public function getAllFilteredBiometrics(array $filters = [], ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = Biometric::query();

        $fields = [
            'biometric_id' => 'string',
            'time' => 'datetime',
            'device_name' => 'string',
            'device_ip' => 'string',
            'sync_status' => 'number'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);
        // // Apply filters
        // if (isset($filters['biometric_id'])) {
        //     $query->where('biometric_id', $filters['biometric_id']);
        // }

        // if (isset($filters['start_date'])) {
        //     $query->where('time', '>=', $filters['start_date']);
        // } else {
        //     $todayStart = Carbon::today()->format('Y-m-d 00:00:00');
        //     $query->where('time', '>=', $todayStart);
        // }

        // if (isset($filters['end_date'])) {
        //     $query->where('time', '<=', $filters['end_date']);
        // }

        // Paginate results
        // return $query->paginate($perPage, ['*'], 'page', $page);
        if($perPage){
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    /**
     * Find a biometric entry by ID
     * *
     * @param int $id Biometric entry ID
     * @return Biometric|null Biometric entry or null if not found
     */

    public function findBiometricById(int $id): ?Biometric
    {
        return Biometric::find($id);
    }

    /**
     * Create a new biometric entry
     * 
     * @param array $data Associative array of biometric data
     * @return Biometric Newly created biometric entry
     */

     /**
      * Create a new biometric entry or update if it already exists
      * 
      * @param array $data Associative array of biometric data
      * @return Biometric Newly created or updated biometric entry
      */
     public function createBiometric(array $data): Biometric
     {
         $attributes = [
             'biometric_id' => $data['biometric_id'],
             'device_name' => $data['device_name'] ?? null,
             'device_ip' => $data['device_ip'] ?? null,
             'time' => $data['time'],
             'created_by' => $data['created_by'] ?? null,
             'updated_by' => $data['updated_by'] ?? null,
         ];
         
         // Include sync_status if provided
         if (isset($data['sync_status'])) {
             $attributes['sync_status'] = $data['sync_status'];
         }
         
         // Use updateOrCreate for upsert functionality
         return Biometric::updateOrCreate(
            [
                'biometric_id' => $data['biometric_id'],
                'time' => $data['time'],
            ],
            $attributes
         );
     }
     
     /**
      * Create multiple biometric entries efficiently
      * 
      * @param array $records Array of biometric records
      * @return int Number of records processed
      */
     public function bulkCreateBiometrics(array $records): int
     {
         if (empty($records)) {
             return 0;
         }
         
         $processed = 0;
         $chunkSize = 1000; // Adjust based on your system's memory
         
         // Process in chunks to avoid memory issues
         foreach (array_chunk($records, $chunkSize) as $chunk) {
             // Create a collection of records to insert/update
             $processedChunk = collect($chunk)->map(function ($data) {
                 $processed++;
                 return [
                     'biometric_id' => $data['biometric_id'],
                     'device_name' => $data['device_name'] ?? null,
                     'time' => $data['time'],
                     'created_by' => $data['created_by'] ?? null,
                     'updated_by' => $data['updated_by'] ?? null,
                     'created_at' => now(),
                     'updated_at' => now(),
                 ];
             })->toArray();
             
             // Use upsert for bulk operations
             Biometric::upsert(
                 $processedChunk, 
                 ['biometric_id', 'time'], // Unique keys to match on
                 ['device_name', 'updated_by', 'updated_at'] // Fields to update if record exists
             );
         }
         
         return $processed;
     }

        /**
        * Update an existing biometric entry
        * 
        * @param int $id Biometric entry ID
        * @param array $data Associative array of biometric data to update
        * @return Biometric|null Updated biometric entry or null if not found
        */
     public function deleteBiometric(int $id): bool
     {
         $biometric = Biometric::find($id);
         if ($biometric) {
             return $biometric->delete();
         }
         return false;
     }


     public function getBiometricWithDetails(string $id)
     {
         return Biometric::with(['employee', 'schedule'])
             ->where('biometric_id', $id)
             ->get();
     }
 
     public function getBiometricsByEmployeeAndDate(string $biometricId, string $date)
     {
         return Biometric::with(['employee', 'schedule' => function($query) use ($date, $biometricId) {
            // For overnight shifts, we need to check both current date and previous date schedules
            $previousDate = \Carbon\Carbon::parse($date)->subDay()->format('Y-m-d');
            
            $query->where(function($q) use ($date, $previousDate, $biometricId) {
                // Include schedules for current date
                $q->whereDate('schedule_date', $date);
                
                // Also include previous day's schedule if it's an overnight shift
                $q->orWhere(function($subQ) use ($previousDate, $biometricId) {
                    $subQ->whereDate('schedule_date', $previousDate)
                         ->whereHas('shift', function($shiftQ) {
                             $shiftQ->where('is_overnight', true);
                         });
                });
            });
        }])->where('biometric_id', $biometricId)
          ->whereDate('time', $date)
          ->get();
     }

     /**
      * Get biometric ID for a given employee ID
      *
      * @param string $employeeId The employee ID to look up
      * @return string|null The biometric ID or null if not found
      */
     public function getBiometricIdByEmployeeId(string $employeeId): ?string
     {
         // Look up the user first
         $user = User::where('employee_id', $employeeId)->first();
             
         if (!$user || !$user->biometric_id) {
             \Log::warning("No biometric ID found for employee ID: $employeeId");
             return null;
         }
         
         return $user->biometric_id;
     }
     
     /**
      * Check if a user exists with this biometric ID and has a schedule for the given date
      *
      * @param string $biometricId The biometric ID to check
      * @param string $date Date in Y-m-d format
      * @return bool True if user and schedule exist, false otherwise
      */
     public function checkUserAndScheduleExist(string $biometricId, string $date): bool
     {
         // First check if an employee exists with this biometric ID
         $user = User::where('biometric_id', $biometricId)->first();
         
         if (!$user) {
             \Log::info("No employee found with biometric ID: $biometricId");
             return false;
         }
         
         // Then check if there's a schedule for this employee on the given date
         $scheduleExists = DB::table('schedules')
             ->where('employee_id', $user->employee_id)
             ->whereDate('schedule_date', $date)
             ->exists();
             
         if (!$scheduleExists) {
             \Log::info("Employee found but no schedule exists for date: $date", [
                 'biometric_id' => $biometricId,
                 'employee_id' => $user->employee_id
             ]);
             return false;
         }
         
         return true;
     }
     
     /**
      * Check if a user exists with the given biometric ID
      *
      * @param string $biometricId The biometric ID to check
      * @return bool True if user exists, false otherwise
      */
     public function checkUserExists(string $biometricId): bool
     {
         $user = User::where('biometric_id', $biometricId)->first();
         
         if (!$user) {
             \Log::info("No employee found with biometric ID: $biometricId");
             return false;
         }
         
         return true;
     }

 
        /**
        * Get all biometric entries with optional filters
        *
        * @param array $filters Associative array of filters
        * @return \Illuminate\Database\Eloquent\Collection List of biometric entries
        */
     public function getAllBiometric(array $filters = [])
     {
         $query = Biometric::query();

         // Only get unsynced records (sync_status = 0)
         $query->where('sync_status', 0);

         // Apply filters
         if (isset($filters['biometric_id'])) {
             $query->where('biometric_id', $filters['biometric_id']);
         }

         if (isset($filters['start_date'])) {
             $query->where('time', '>=', $filters['start_date']);
         } else {
             $todayStart = Carbon::today()->format('Y-m-d 00:00:00');
             $query->where('time', '>=', $todayStart);
         }

         if (isset($filters['end_date'])) {
             $query->where('time', '<=', $filters['end_date']);
         }

         // Return results
         return $query->get();
     }
   
}
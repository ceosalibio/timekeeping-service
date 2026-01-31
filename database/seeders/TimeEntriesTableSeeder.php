<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\TimeEntries;
use App\Repositories\TimeEntriesRepository;
use App\Services\TimeEntriesService;
use App\Repositories\ScheduleRepository;

class TimeEntriesTableSeeder extends Seeder
{
    protected TimeEntriesRepository $timeEntriesRepository;
    protected TimeEntriesService $timeEntriesService;
    protected ScheduleRepository $scheduleRepository;
    public function __construct(TimeEntriesRepository $timeEntriesRepository, TimeEntriesService $timeEntriesService, ScheduleRepository $scheduleRepository)
    {
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->timeEntriesService = $timeEntriesService;
        $this->scheduleRepository = $scheduleRepository;
    }
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();
        $data = [];
        for ($i = 1; $i <= 10; $i++) {
            $empId = 'EMP' . str_pad($i, 3, '0', STR_PAD_LEFT);
            $data[] = [
                'time_in' => $today->copy()->setTime(8, 0, 0)->toDateTimeString(),
                'time_out' => $today->copy()->setTime(17, 0, 0)->toDateTimeString(),
                'employee_id' => $empId,
                'biometric_id' => $empId,
                'break_in' => '',
                'break_out' => '',
                'total_hours' => 8,
                'total_days' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            // $data[] = [
            //     'time_in' => $tomorrow->copy()->setTime(8, 0, 0)->toDateTimeString(),
            //     'time_out' => $tomorrow->copy()->setTime(17, 0, 0)->toDateTimeString(),
            //     'employee_id' => $empId,
            //     'biometric_id' => $empId,
            //     'break_in' => '',
            //     'break_out' => '',
            //     'total_hours' => 8,
            //     'total_days' => 1,
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ];
        }
            //     'time_in' => '2025-09-01 08:00:00',
            //     'time_out' => '2025-09-01 17:00:00',
            //     'employee_id' => 'EMP002',
            //     'biometric_id' => 'EMP002',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-01 08:00:00',
            //     'time_out' => '2025-09-01 17:00:00',
            //     'employee_id' => 'EMP003',
            //     'biometric_id' => 'EMP003',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-01 08:00:00',
            //     'time_out' => '2025-09-01 17:00:00',
            //     'employee_id' => 'EMP004',
            //     'biometric_id' => 'EMP004',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-02 08:00:00',
            //     'time_out' => '2025-09-02 17:00:00',
            //     'employee_id' => 'EMP001',
            //     'biometric_id' => 'EMP001',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-02 08:00:00',
            //     'time_out' => '2025-09-02 17:00:00',
            //     'employee_id' => 'EMP002',
            //     'biometric_id' => 'EMP002',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-02 08:00:00',
            //     'time_out' => '2025-09-02 17:00:00',
            //     'employee_id' => 'EMP003',
            //     'biometric_id' => 'EMP003',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-02 08:00:00',
            //     'time_out' => '2025-09-02 17:00:00',
            //     'employee_id' => 'EMP004',
            //     'biometric_id' => 'EMP004',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-03 08:00:00',
            //     'time_out' => '2025-09-03 17:00:00',
            //     'employee_id' => 'EMP001',
            //     'biometric_id' => 'EMP001',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-03 08:00:00',
            //     'time_out' => '2025-09-03 17:00:00',
            //     'employee_id' => 'EMP002',
            //     'biometric_id' => 'EMP002',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-03 08:00:00',
            //     'time_out' => '2025-09-03 17:00:00',
            //     'employee_id' => 'EMP003',
            //     'biometric_id' => 'EMP003',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-03 08:00:00',
            //     'time_out' => '2025-09-03 17:00:00',
            //     'employee_id' => 'EMP004',
            //     'biometric_id' => 'EMP004',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-04 08:00:00',
            //     'time_out' => '2025-09-04 17:00:00',
            //     'employee_id' => 'EMP001',
            //     'biometric_id' => 'EMP001',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-04 08:00:00',
            //     'time_out' => '2025-09-04 17:00:00',
            //     'employee_id' => 'EMP002',
            //     'biometric_id' => 'EMP002',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-04 08:00:00',
            //     'time_out' => '2025-09-04 17:00:00',
            //     'employee_id' => 'EMP003',
            //     'biometric_id' => 'EMP003',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-04 08:00:00',
            //     'time_out' => '2025-09-04 17:00:00',
            //     'employee_id' => 'EMP004',
            //     'biometric_id' => 'EMP004',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-05 08:00:00',
            //     'time_out' => '2025-09-05 17:00:00',
            //     'employee_id' => 'EMP001',
            //     'biometric_id' => 'EMP001',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-05 08:00:00',
            //     'time_out' => '2025-09-05 17:00:00',
            //     'employee_id' => 'EMP002',
            //     'biometric_id' => 'EMP002',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-05 08:00:00',
            //     'time_out' => '2025-09-05 17:00:00',
            //     'employee_id' => 'EMP003',
            //     'biometric_id' => 'EMP003',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-05 08:00:00',
            //     'time_out' => '2025-09-05 17:00:00',
            //     'employee_id' => 'EMP004',
            //     'biometric_id' => 'EMP004',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-06 08:00:00',
            //     'time_out' => '2025-09-06 17:00:00',
            //     'employee_id' => 'EMP001',
            //     'biometric_id' => 'EMP001',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-06 08:00:00',
            //     'time_out' => '2025-09-06 17:00:00',
            //     'employee_id' => 'EMP002',
            //     'biometric_id' => 'EMP002',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-06 08:00:00',
            //     'time_out' => '2025-09-06 17:00:00',
            //     'employee_id' => 'EMP003',
            //     'biometric_id' => 'EMP003',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-06 08:00:00',
            //     'time_out' => '2025-09-06 17:00:00',
            //     'employee_id' => 'EMP004',
            //     'biometric_id' => 'EMP004',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-07 08:00:00',
            //     'time_out' => '2025-09-07 17:00:00',
            //     'employee_id' => 'EMP001',
            //     'biometric_id' => 'EMP001',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-07 08:00:00',
            //     'time_out' => '2025-09-07 17:00:00',
            //     'employee_id' => 'EMP002',
            //     'biometric_id' => 'EMP002',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-07 08:00:00',
            //     'time_out' => '2025-09-07 17:00:00',
            //     'employee_id' => 'EMP003',
            //     'biometric_id' => 'EMP003',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],
            // [
            //     'time_in' => '2025-09-07 08:00:00',
            //     'time_out' => '2025-09-07 17:00:00',
            //     'employee_id' => 'EMP004',
            //     'biometric_id' => 'EMP004',
            //     'break_in' => '12:00:00',
            //     'break_out' => '13:00:00',
            //     'created_at' => now(),
            //     'updated_at' => now(),
            // ],

        foreach ($data as $entry) {
            // Calculate total_hours
            if ($entry['time_in'] && $entry['time_out']) {
                $timeIn = Carbon::parse($entry['time_in']);
                $timeOut = Carbon::parse($entry['time_out']);
                $totalHours = $timeOut->diffInHours($timeIn);

                // Subtract break time if both break_in and break_out are provided
                if (isset($entry['break_in']) && isset($entry['break_out'])) {
                    $breakIn = Carbon::parse($entry['break_in']);
                    $breakOut = Carbon::parse($entry['break_out']);
                    $breakHours = $breakOut->diffInHours($breakIn);
                    $totalHours -= $breakHours;
                }

                $entry['total_hours'] = max(0, $totalHours); // Ensure non-negative hours
            } else {
                $entry['total_hours'] = 0;
            }

            // Get schedule for the employee and date
            $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn(
                $entry['employee_id'], 
                Carbon::parse($entry['time_in'])->toDateString()
            );
            // echo "Found schedule for Employee {$entry['employee_id']} on " . Carbon::parse($entry['time_in'])->toDateString() . ": " . ($schedule ? 'Yes' : 'No') . "\n";

            // Set schedule_id from found schedule
            if ($schedule) {
                $entry['schedule_id'] = $schedule->id;
            }

            // Insert the record using the repository to ensure any model events are triggered
            $this->timeEntriesRepository->createTimeEntry($entry);
        }
    }
}
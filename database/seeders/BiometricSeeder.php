<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Services\BiometricService;

class BiometricSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    protected BiometricService $biometricService;

    public function __construct(BiometricService $biometricService)
    {
        $this->biometricService = $biometricService;
    }

    public function run(): void
    {
        $today = now()->toDateString();
        $biometricData = [];
        $times = ['07:55:00', '11:03:00', '12:12:00', '17:14:00'];
        for ($i = 1; $i <= 10; $i++) {
            $empId = 'EMP' . str_pad($i, 3, '0', STR_PAD_LEFT);
            foreach ($times as $time) {
                $biometricData[] = [
                    'biometric_id' => $empId,
                    'time' => $today . ' ' . $time,
                    'device_name' => 'test',
                    'device_ip' => '123',
                    // "entry_date" => $today,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        \Log::info('Seeding biometrics with data: ', $biometricData);
        $this->biometricService->createBiometric($biometricData);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\LeaveEarnHourMasterList;
class LeaveEarnHourSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
            $data = [
                ['hours' => 1, 'equivalent_days' => 0.125],
                ['hours' => 2, 'equivalent_days' => 0.250],
                ['hours' => 3, 'equivalent_days' => 0.375],
                ['hours' => 4, 'equivalent_days' => 0.500],
                ['hours' => 5, 'equivalent_days' => 0.625],
                ['hours' => 6, 'equivalent_days' => 0.750],
                ['hours' => 7, 'equivalent_days' => 0.875],
                ['hours' => 8, 'equivalent_days' => 1.000],
            ];
            LeaveEarnHourMasterList::insert($data);
    }
}

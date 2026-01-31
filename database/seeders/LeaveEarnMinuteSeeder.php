<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\LeaveEarnMinuteMasterList;

class LeaveEarnMinuteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
            $data = [
                ['minutes' => 1, 'equivalent_days' => 0.002],
                ['minutes' => 2, 'equivalent_days' => 0.004],
                ['minutes' => 3, 'equivalent_days' => 0.006],
                ['minutes' => 4, 'equivalent_days' => 0.008],
                ['minutes' => 5, 'equivalent_days' => 0.010],
                ['minutes' => 6, 'equivalent_days' => 0.012],
                ['minutes' => 7, 'equivalent_days' => 0.015],
                ['minutes' => 8, 'equivalent_days' => 0.017],
                ['minutes' => 9, 'equivalent_days' => 0.019],
                ['minutes' => 10, 'equivalent_days' => 0.021],
                ['minutes' => 11, 'equivalent_days' => 0.023],
                ['minutes' => 12, 'equivalent_days' => 0.025],
                ['minutes' => 13, 'equivalent_days' => 0.027],
                ['minutes' => 14, 'equivalent_days' => 0.029],
                ['minutes' => 15, 'equivalent_days' => 0.031],
                ['minutes' => 16, 'equivalent_days' => 0.033],
                ['minutes' => 17, 'equivalent_days' => 0.035],
                ['minutes' => 18, 'equivalent_days' => 0.037],
                ['minutes' => 19, 'equivalent_days' => 0.040],
                ['minutes' => 20, 'equivalent_days' => 0.042],
                ['minutes' => 21, 'equivalent_days' => 0.044],
                ['minutes' => 22, 'equivalent_days' => 0.046],
                ['minutes' => 23, 'equivalent_days' => 0.048],
                ['minutes' => 24, 'equivalent_days' => 0.050],
                ['minutes' => 25, 'equivalent_days' => 0.052],
                ['minutes' => 26, 'equivalent_days' => 0.054],
                ['minutes' => 27, 'equivalent_days' => 0.056],
                ['minutes' => 28, 'equivalent_days' => 0.058],
                ['minutes' => 29, 'equivalent_days' => 0.060],
                ['minutes' => 30, 'equivalent_days' => 0.062],
                ['minutes' => 31, 'equivalent_days' => 0.065],
                ['minutes' => 32, 'equivalent_days' => 0.067],
                ['minutes' => 33, 'equivalent_days' => 0.069],
                ['minutes' => 34, 'equivalent_days' => 0.071],
                ['minutes' => 35, 'equivalent_days' => 0.073],
                ['minutes' => 36, 'equivalent_days' => 0.075],
                ['minutes' => 37, 'equivalent_days' => 0.077],
                ['minutes' => 38, 'equivalent_days' => 0.079],
                ['minutes' => 39, 'equivalent_days' => 0.081],
                ['minutes' => 40, 'equivalent_days' => 0.083],
                ['minutes' => 41, 'equivalent_days' => 0.085],
                ['minutes' => 42, 'equivalent_days' => 0.088],
                ['minutes' => 43, 'equivalent_days' => 0.090],
                ['minutes' => 44, 'equivalent_days' => 0.092],
                ['minutes' => 45, 'equivalent_days' => 0.094],
                ['minutes' => 46, 'equivalent_days' => 0.096],
                ['minutes' => 47, 'equivalent_days' => 0.098],
                ['minutes' => 48, 'equivalent_days' => 0.100],
                ['minutes' => 49, 'equivalent_days' => 0.102],
                ['minutes' => 50, 'equivalent_days' => 0.104],
                ['minutes' => 51, 'equivalent_days' => 0.106],
                ['minutes' => 52, 'equivalent_days' => 0.108],
                ['minutes' => 53, 'equivalent_days' => 0.110],
                ['minutes' => 54, 'equivalent_days' => 0.112],
                ['minutes' => 55, 'equivalent_days' => 0.115],
                ['minutes' => 56, 'equivalent_days' => 0.117],
                ['minutes' => 57, 'equivalent_days' => 0.119],
                ['minutes' => 58, 'equivalent_days' => 0.121],
                ['minutes' => 59, 'equivalent_days' => 0.123],
                ['minutes' => 60, 'equivalent_days' => 0.125],
            ];
            LeaveEarnMinuteMasterList::insert($data);
    }
}

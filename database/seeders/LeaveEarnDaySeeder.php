<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\LeaveEarnDayMasterList;

class LeaveEarnDaySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            ['days' => 1, 'earn' => 0.042, "days_absent" => 29],
            ['days' => 2, 'earn' => 0.083, "days_absent" => 28],
            ['days' => 3, 'earn' => 0.125, "days_absent" => 27],
            ['days' => 4, 'earn' => 0.167, "days_absent" => 26],
            ['days' => 5, 'earn' => 0.208, "days_absent" => 25],
            ['days' => 6, 'earn' => 0.250, "days_absent" => 24],
            ['days' => 7, 'earn' => 0.292, "days_absent" => 23],
            ['days' => 8, 'earn' => 0.333, "days_absent" => 22],
            ['days' => 9, 'earn' => 0.375, "days_absent" => 21],
            ['days' => 10, 'earn' => 0.417, "days_absent" => 20],
            ['days' => 11, 'earn' => 0.458, "days_absent" => 19],
            ['days' => 12, 'earn' => 0.500, "days_absent" => 18],
            ['days' => 13, 'earn' => 0.542, "days_absent" => 17],
            ['days' => 14, 'earn' => 0.583, "days_absent" => 16],
            ['days' => 15, 'earn' => 0.625, "days_absent" => 15],
            ['days' => 16, 'earn' => 0.667, "days_absent" => 14],
            ['days' => 17, 'earn' => 0.708, "days_absent" => 13],
            ['days' => 18, 'earn' => 0.750, "days_absent" => 12],
            ['days' => 19, 'earn' => 0.792, "days_absent" => 11],
            ['days' => 20, 'earn' => 0.833, "days_absent" => 10],
            ['days' => 21, 'earn' => 0.875, "days_absent" => 9],
            ['days' => 22, 'earn' => 0.917, "days_absent" => 8],
            ['days' => 23, 'earn' => 0.958, "days_absent" => 7],
            ['days' => 24, 'earn' => 1.000, "days_absent" => 6],
            ['days' => 25, 'earn' => 1.042, "days_absent" => 5],
            ['days' => 26, 'earn' => 1.083, "days_absent" => 4],
            ['days' => 27, 'earn' => 1.125, "days_absent" => 3],
            ['days' => 28, 'earn' => 1.167, "days_absent" => 2],
            ['days' => 29, 'earn' => 1.208, "days_absent" => 1],
            ['days' => 30, 'earn' => 1.250, "days_absent" => 0],
        ];
        LeaveEarnDayMasterList::insert($data);
    }
}

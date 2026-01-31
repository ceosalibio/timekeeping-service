<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class ShiftSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('shifts')->insert([
            [
                'time_in' => '09:00',
                'time_out' => '18:00',
                'is_no_break' => false,
                'is_remote' => false,
                'is_traverse' => false,
                'max_time_in' => '09:00',
                'break_out' => '12:00',
                'break_in' => '13:00',
                'description' => '8 Hours Straight Duty [09:00AM -06:00PM]',
                'min_work_hours' => 8,
                'color' => '#FF8C00',
            ],
             [
                'time_in' => '08:00',
                'time_out' => '17:00',
                'is_no_break' => false,
                'is_remote' => false,
                'is_traverse' => false,
                'max_time_in' => '08:00',
                'break_out' => '12:00',
                'break_in' => '13:00',
                'description' => '8 Hours Straight Duty [08:00AM -05:00PM]',
                'min_work_hours' => 8,
                'color' => '#FF8C00',
            ],

            [
                'time_in' => '07:00',
                'time_out' => '06:00',
                'is_no_break' => false,
                'is_remote' => false,
                'is_traverse' => false,
                'max_time_in' => '09:00',
                'break_out' => '12:00',
                'break_in' => '13:00',
                'description' => '8 Hours Straight Duty [07:00AM -04:00PM]',
                'min_work_hours' => 8,
                'color' => '#FF8C00',
            ],
             [
                'time_in' => '07:00',
                'time_out' => '18:00',
                'is_no_break' => false,
                'is_remote' => false,
                'is_traverse' => false,
                'max_time_in' => '08:00',
                'break_out' => '12:00',
                'break_in' => '13:00',
                'description' => '8 Hours Gliding Duty [07:00AM -06:00PM]',
                'min_work_hours' => 8,
                'color' => '#FF8C00',
            ],
            [
                'time_in' => '06:00',
                'time_out' => '18:00',
                'is_no_break' => true,
                'is_remote' => false,
                'is_traverse' => false,
                'max_time_in' => '06:00',
                'break_out' => '10:00',
                'break_in' => '11:00',
                'description' => '12 Hours Straight Duty (NO BREAK) [06:00AM -06:00PM]',
                'min_work_hours' => 12,
                'color' => '#FF8C00',
            ],
            [
                'time_in' => '18:00',
                'time_out' => '06:00',
                'is_no_break' => true,
                'is_remote' => false,
                'is_traverse' => false,
                'max_time_in' => '18:00',
                'break_out' => '10:00',
                'break_in' => '11:00',
                'description' => '12 Hours Straight Duty (NO BREAK) [06:00PM -06:00AM]',
                'min_work_hours' => 12,
                'color' => '#FF8C00',
            ],
            [
                'time_in' => '08:00',
                'time_out' => '20:00',
                'is_no_break' => true,
                'is_remote' => false,
                'is_traverse' => false,
                'max_time_in' => '08:00',
                'break_out' => '12:00',
                'break_in' => '13:00',
                'description' => '12 Hours Straight Duty (NO NOON/DINNER BREAK) [08:00AM -08:00PM]',
                'min_work_hours' => 12,
                'color' => '#FF8C00',
            ],
            [
                'time_in' => '20:00',
                'time_out' => '08:00',
                'is_no_break' => true,
                'is_remote' => false,
                'is_traverse' => false,
                'max_time_in' => '20:00',
                'break_out' => '12:00',
                'break_in' => '13:00',
                'description' => '12 Hours Straight Duty (NO NOON/DINNER BREAK) [08:00PM -08:00AM]',
                'min_work_hours' => 12,
                'color' => '#FF8C00',
            ],
            [
                'time_in' => '13:00',
                'time_out' => '05:00',
                'is_no_break' => true,
                'is_remote' => false,
                'is_traverse' => false,
                'max_time_in' => '20:00',
                'break_out' => '12:00',
                'break_in' => '13:00',
                'description' => '16 Hours Straight Duty (NO DINNER BREAK) [01:00PM -05:00AM]',
                'min_work_hours' => 16,
                'color' => '#FF8C00',
            ],
            [
                'time_in' => '07:00',
                'time_out' => '07:00',
                'is_no_break' => false,
                'is_remote' => false,
                'is_traverse' => false,
                'max_time_in' => '20:00',
                'break_out' => '12:00',
                'break_in' => '13:00',
                'description' => '24 Hours Straight Duty [07:00AM -07:00AM]',
                'min_work_hours' => 24,
                'color' => '#FF8C00',
            ],
        ]);
    }
}

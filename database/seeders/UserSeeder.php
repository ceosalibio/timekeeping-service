<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            'HR',
            'Finance',
            'IT',
            'Operations',
            'Marketing',
        ];

        $sections = [
            'Section A',
            'Section B',
            'Section C',
            'Section D',
            'Section E',
        ];

        $positions = [
            'Manager',
            'Assistant',
        ];

        $employeeNumber = 1;

        foreach ($departments as $index => $department) {
            for ($i = 0; $i < 2; $i++) {
                User::create([
                    'employee_id' => 'EMP' . str_pad($employeeNumber, 3, '0', STR_PAD_LEFT),
                    'employee_name' => "Employee {$employeeNumber}",
                    'biometric_id' => 'EMP' . str_pad($employeeNumber, 3, '0', STR_PAD_LEFT),
                    'position' => $positions[$i % 2],
                    'department' => $department,
                    'section' => $sections[$index],
                    'email' => "employee{$employeeNumber}@example.com",
                    'password' => Hash::make('password123'),
                ]);

                $employeeNumber++;
            }
        }
    }
}

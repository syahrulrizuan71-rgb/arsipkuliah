<?php

namespace Database\Seeders;

use App\Models\Semester;
use Illuminate\Database\Seeder;

class SemesterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $semesters = [
            ['name' => 'Semester 1', 'order_number' => 1, 'is_active' => true],
            ['name' => 'Semester 2', 'order_number' => 2, 'is_active' => true],
            ['name' => 'Semester 3', 'order_number' => 3, 'is_active' => true],
            ['name' => 'Semester 4', 'order_number' => 4, 'is_active' => true],
            ['name' => 'Semester 5', 'order_number' => 5, 'is_active' => true],
            ['name' => 'Semester 6', 'order_number' => 6, 'is_active' => true],
            ['name' => 'Semester 7', 'order_number' => 7, 'is_active' => true],
            ['name' => 'Semester 8', 'order_number' => 8, 'is_active' => true],
            ['name' => 'Semester Pendek', 'order_number' => 9, 'is_active' => true],
        ];

        foreach ($semesters as $semester) {
            Semester::updateOrCreate(
                ['name' => $semester['name']],
                $semester
            );
        }
    }
}

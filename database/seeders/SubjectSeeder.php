<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subjects = [
            [
                'code' => 'IF101',
                'name' => 'Algoritma & Pemrograman',
                'study_program' => 'Teknik Informatika',
                'is_active' => true,
            ],
            [
                'code' => 'IF201',
                'name' => 'Basis Data',
                'study_program' => 'Teknik Informatika',
                'is_active' => true,
            ],
            [
                'code' => 'IF301',
                'name' => 'Pemrograman Web',
                'study_program' => 'Teknik Informatika',
                'is_active' => true,
            ],
            [
                'code' => 'IF302',
                'name' => 'Jaringan Komputer',
                'study_program' => 'Teknik Informatika',
                'is_active' => true,
            ],
            [
                'code' => 'SI301',
                'name' => 'Rekayasa Perangkat Lunak',
                'study_program' => 'Sistem Informasi',
                'is_active' => true,
            ],
        ];

        foreach ($subjects as $subject) {
            Subject::updateOrCreate(
                ['code' => $subject['code']],
                $subject
            );
        }
    }
}

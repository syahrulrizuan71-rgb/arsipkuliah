<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Tugas Kuliah',
                'slug' => 'tugas-kuliah',
                'icon' => 'clipboard-list',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Makalah',
                'slug' => 'makalah',
                'icon' => 'file-text',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Laporan Praktikum',
                'slug' => 'laporan-praktikum',
                'icon' => 'flask-conical',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Presentasi',
                'slug' => 'presentasi',
                'icon' => 'presentation',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Project / Source Code',
                'slug' => 'project-source-code',
                'icon' => 'code-2',
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'name' => 'Lainnya',
                'slug' => 'lainnya',
                'icon' => 'folder',
                'sort_order' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}

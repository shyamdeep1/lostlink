<?php

declare(strict_types=1);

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
            ['name' => 'Personal item', 'icon' => null],
            ['name' => 'Technology', 'icon' => null],
            ['name' => 'Keys', 'icon' => null],
            ['name' => 'Clothing', 'icon' => null],
            ['name' => 'Accessories', 'icon' => null],
            ['name' => 'Other', 'icon' => null],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['name' => $category['name']],
                ['icon' => $category['icon']]
            );
        }
    }
}

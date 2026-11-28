<?php

namespace Modules\Secretary\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Secretary\Entities\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $categories = [
            ['category_name' => 'General', 'description' => 'General inquiries and support', 'color' => 'primary', 'sort_order' => 1, 'is_active' => true],
            ['category_name' => 'Technical', 'description' => 'Technical issues and bugs', 'color' => 'danger', 'sort_order' => 2, 'is_active' => true],
            ['category_name' => 'Feature Request', 'description' => 'New feature requests', 'color' => 'success', 'sort_order' => 3, 'is_active' => true],
            ['category_name' => 'Billing', 'description' => 'Billing and payment issues', 'color' => 'warning', 'sort_order' => 4, 'is_active' => true],
            ['category_name' => 'Account', 'description' => 'Account management and settings', 'color' => 'info', 'sort_order' => 5, 'is_active' => true],
        ];

        foreach ($categories as $categoryData) {
            Category::firstOrCreate(['category_name' => $categoryData['category_name']], $categoryData);
        }
    }
}

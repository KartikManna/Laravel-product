<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Default catalog category names.
     *
     * @var list<string>
     */
    private const array DEFAULT_CATEGORIES = [
        'Electronics',
        'Audio & Headphones',
        'Accessories',
        'Home Office',
        'Wearables',
        'Networking',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::DEFAULT_CATEGORIES as $name) {
            Category::query()->firstOrCreate(['name' => $name]);
        }
    }
}

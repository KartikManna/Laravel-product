<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed sample products and attach categories.
     */
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'name');

        if ($categories->isEmpty()) {
            $this->call(CategorySeeder::class);
            $categories = Category::query()->pluck('id', 'name');
        }

        $catalog = [
            [
                'name' => 'Noise-Canceling Studio Headphones',
                'price' => '299.99',
                'description' => 'Wireless over-ear headphones with active noise cancellation and 40-hour battery life.',
                'status' => ProductStatus::Active,
                'categories' => ['Electronics', 'Audio & Headphones'],
            ],
            [
                'name' => 'Mechanical Tactile Keyboard',
                'price' => '149.50',
                'description' => 'Hot-swappable 75% aluminum mechanical keyboard with USB-C and Bluetooth connectivity.',
                'status' => ProductStatus::Active,
                'categories' => ['Electronics', 'Home Office', 'Accessories'],
            ],
            [
                'name' => '4K USB-C Docking Station',
                'price' => '189.00',
                'description' => 'Dual-display docking station with 100W power delivery and Gigabit Ethernet.',
                'status' => ProductStatus::Active,
                'categories' => ['Home Office', 'Accessories', 'Networking'],
            ],
            [
                'name' => 'Fitness & Sleep Smart Ring',
                'price' => '249.00',
                'description' => 'Lightweight titanium wearable tracking heart rate variability and sleep stages.',
                'status' => ProductStatus::Active,
                'categories' => ['Electronics', 'Wearables'],
            ],
            [
                'name' => 'Wi-Fi 7 Mesh Router Pack',
                'price' => '379.95',
                'description' => 'Tri-band mesh system engineered for low-latency enterprise home offices.',
                'status' => ProductStatus::Active,
                'categories' => ['Electronics', 'Networking'],
            ],
            [
                'name' => 'Braided Thunderbolt 4 Cable',
                'price' => '39.99',
                'description' => '2-meter 40Gbps data and 240W charging cable with reinforced aluminum connectors.',
                'status' => ProductStatus::Inactive,
                'categories' => ['Accessories'],
            ],
        ];

        foreach ($catalog as $item) {
            $categoryIds = collect($item['categories'])
                ->map(fn (string $categoryName): ?int => $categories->get($categoryName))
                ->filter()
                ->values()
                ->all();

            $product = Product::query()->firstOrCreate(
                ['name' => $item['name']],
                [
                    'price' => $item['price'],
                    'description' => $item['description'],
                    'status' => $item['status'],
                ],
            );

            $product->categories()->syncWithoutDetaching($categoryIds);
        }

        if (Product::query()->count() < 15) {
            $allCategoryIds = $categories->values();

            Product::factory()
                ->count(10)
                ->create()
                ->each(function (Product $product) use ($allCategoryIds): void {
                    if ($allCategoryIds->isNotEmpty()) {
                        $product->categories()->syncWithoutDetaching(
                            $allCategoryIds->random(min(2, $allCategoryIds->count()))->all()
                        );
                    }
                });
        }
    }
}

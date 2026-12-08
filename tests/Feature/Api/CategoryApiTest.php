<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

beforeEach(function (): void {
    config()->set('services.api.app_key', '123456');
});

describe('Category API endpoints', function (): void {
    it('requires a valid X-APP-KEY header', function (): void {
        $this->getJson('/api/categories')
            ->assertUnauthorized();
    });

    it('lists categories ordered alphabetically', function (): void {
        Category::factory()->create(['name' => 'Wearables']);
        Category::factory()->create(['name' => 'Audio']);

        $response = $this->getJson('/api/categories', [
            'Accept' => 'application/json',
            'X-APP-KEY' => '123456',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.name', 'Audio')
            ->assertJsonPath('data.1.name', 'Wearables');
    });

    it('creates a category and rejects duplicate names', function (): void {
        $headers = ['Accept' => 'application/json', 'X-APP-KEY' => '123456'];

        $createResponse = $this->postJson('/api/categories', ['name' => 'Gaming'], $headers);
        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.name', 'Gaming');

        $this->assertDatabaseHas('categories', ['name' => 'Gaming']);

        $duplicateResponse = $this->postJson('/api/categories', ['name' => 'Gaming'], $headers);
        $duplicateResponse
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['name']]);
    });

    it('deletes a category and invalidates cached product lists', function (): void {
        $headers = ['Accept' => 'application/json', 'X-APP-KEY' => '123456'];
        $category = Category::factory()->create(['name' => 'Legacy']);
        $product = Product::factory()->create(['name' => 'Adapter']);
        $product->categories()->attach($category);

        // Warm the product list cache.
        $this->getJson('/api/products', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data.0.categories');

        $versionBefore = Cache::get('products:cache_version');

        $this->deleteJson("/api/categories/{$category->id}", [], $headers)
            ->assertOk();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        expect(Cache::get('products:cache_version'))->toBeGreaterThan((int) $versionBefore);

        $this->getJson('/api/products', $headers)
            ->assertOk()
            ->assertJsonCount(0, 'data.0.categories');
    });
});

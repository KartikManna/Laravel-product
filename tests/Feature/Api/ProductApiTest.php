<?php

use App\Enums\ProductStatus;
use App\Events\ProductCreated;
use App\Models\Category;
use App\Models\Product;
use App\Notifications\ProductCreatedNotification;
use App\Services\ProductCacheService;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    config()->set('services.api.app_key', '123456');
    config()->set('services.api.notification_email', 'catalog-alerts@example.com');
});

/**
 * Build standard authenticated API headers.
 *
 * @return array<string, string>
 */
function apiHeaders(string $appKey = '123456'): array
{
    return [
        'Accept' => 'application/json',
        'X-APP-KEY' => $appKey,
    ];
}

describe('API key authentication', function (): void {
    it('rejects requests missing the X-APP-KEY header with 401', function (): void {
        $response = $this->getJson('/api/products');

        $response
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Unauthorized. Invalid or missing X-APP-KEY header.',
                'data' => null,
            ])
            ->assertJsonStructure(['success', 'message', 'data', 'errors' => ['x_app_key']]);
    });

    it('rejects requests with an invalid X-APP-KEY header with 401', function (): void {
        $response = $this->getJson('/api/products', apiHeaders('wrong-key'));

        $response
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'data' => null,
            ]);
    });
});

describe('Listing, searching, filtering, and caching products', function (): void {
    it('lists paginated products ordered by newest with categories eager loaded', function (): void {
        $electronics = Category::factory()->create(['name' => 'Electronics']);
        $older = Product::factory()->active()->create([
            'name' => 'Older Product',
            'created_at' => now()->subDays(2),
        ]);
        $newer = Product::factory()->active()->create([
            'name' => 'Newer Product',
            'created_at' => now()->subHour(),
        ]);
        $newer->categories()->attach($electronics);

        $response = $this->getJson('/api/products?per_page=10', apiHeaders());

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Products retrieved successfully.',
                'errors' => null,
            ])
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.categories.0.name', 'Electronics')
            ->assertJsonPath('data.1.id', $older->id);
    });

    it('searches products by name and escapes SQL wildcards safely', function (): void {
        Product::factory()->active()->create(['name' => 'Studio Monitor 100%']);
        Product::factory()->active()->create(['name' => 'Studio Monitor Pro']);
        Product::factory()->active()->create(['name' => 'Wireless Mouse']);

        $response = $this->getJson('/api/products?search=100%25', apiHeaders());

        $response
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Studio Monitor 100%');
    });

    it('filters products by status using active and inactive scopes', function (string $statusQuery, string $expectedName): void {
        Product::factory()->active()->create(['name' => 'Active Item']);
        Product::factory()->inactive()->create(['name' => 'Inactive Item']);

        $response = $this->getJson("/api/products?status={$statusQuery}", apiHeaders());

        $response
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', $expectedName);
    })->with([
        'numeric active' => ['1', 'Active Item'],
        'string active' => ['active', 'Active Item'],
        'numeric inactive' => ['0', 'Inactive Item'],
        'string inactive' => ['inactive', 'Inactive Item'],
    ]);

    it('filters products by category_id', function (): void {
        $audio = Category::factory()->create(['name' => 'Audio']);
        $office = Category::factory()->create(['name' => 'Office']);
        $headphones = Product::factory()->create(['name' => 'Headphones']);
        $desk = Product::factory()->create(['name' => 'Standing Desk']);
        $headphones->categories()->attach($audio);
        $desk->categories()->attach($office);

        $response = $this->getJson("/api/products?category_id={$audio->id}", apiHeaders());

        $response
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $headphones->id);
    });

    it('caches the product list response and invalidates automatically on product mutations', function (): void {
        $product = Product::factory()->active()->create(['name' => 'Original Cached Name']);
        $cacheService = app(ProductCacheService::class);
        $initialKey = $cacheService->buildCacheKey([
            'search' => null,
            'status' => null,
            'category_id' => null,
            'per_page' => 15,
            'page' => 1,
        ]);

        $firstResponse = $this->getJson('/api/products', apiHeaders());
        $firstResponse->assertOk()->assertJsonPath('data.0.name', 'Original Cached Name');
        expect(Cache::has($initialKey))->toBeTrue();

        // Bypass Eloquent directly in DB to verify the second request is served from cache.
        DB::table('products')->where('id', $product->id)->update(['name' => 'Direct DB Change']);
        $cachedResponse = $this->getJson('/api/products', apiHeaders());
        $cachedResponse->assertOk()->assertJsonPath('data.0.name', 'Original Cached Name');

        // Updating via API triggers ProductObserver::updated(), bumping cache version.
        $this->putJson("/api/products/{$product->id}", ['name' => 'Updated Via API'], apiHeaders())
            ->assertOk();

        $refreshedResponse = $this->getJson('/api/products', apiHeaders());
        $refreshedResponse->assertOk()->assertJsonPath('data.0.name', 'Updated Via API');
    });

    it('returns valid nested category arrays on cache hits with serialized cache drivers', function (): void {
        config()->set('cache.default', 'file');
        Cache::forgetDriver('file');

        $category = Category::factory()->create(['name' => 'Serialized Category']);
        $product = Product::factory()->active()->create(['name' => 'Serialized Product']);
        $product->categories()->attach($category);

        // First request populates the serialized file cache.
        $this->getJson('/api/products', apiHeaders())
            ->assertOk()
            ->assertJsonPath('data.0.categories.0.name', 'Serialized Category');

        // Second request hits the serialized file cache (with serializable_classes => false).
        $this->getJson('/api/products', apiHeaders())
            ->assertOk()
            ->assertJsonPath('data.0.categories.0.id', $category->id)
            ->assertJsonPath('data.0.categories.0.name', 'Serialized Category');
    });
});

describe('Creating products', function (): void {
    it('creates a product with categories, dispatches ProductCreated event, and queues notification', function (): void {
        Notification::fake();
        $category = Category::factory()->create(['name' => 'Wearables']);

        $response = $this->postJson('/api/products', [
            'name' => 'Smart Watch Pro',
            'price' => 349.99,
            'description' => 'AMOLED fitness tracker.',
            'status' => ProductStatus::Active->value,
            'category_ids' => [$category->id],
        ], apiHeaders());

        $response
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Product created successfully.',
                'errors' => null,
            ])
            ->assertJsonPath('data.name', 'Smart Watch Pro')
            ->assertJsonPath('data.price', 349.99)
            ->assertJsonPath('data.status', 1)
            ->assertJsonPath('data.categories.0.id', $category->id);

        $this->assertDatabaseHas('products', [
            'name' => 'Smart Watch Pro',
            'status' => ProductStatus::Active->value,
        ]);

        Notification::assertSentOnDemand(
            ProductCreatedNotification::class,
            function (ProductCreatedNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
                return in_array('mail', $channels, true)
                    && $notification->product->name === 'Smart Watch Pro'
                    && $notifiable->routes['mail'] === 'catalog-alerts@example.com';
            },
        );
    });

    it('dispatches the ProductCreated event when a product is created', function (): void {
        Event::fake([ProductCreated::class]);

        $response = $this->postJson('/api/products', [
            'name' => 'Event Test Product',
            'price' => 49.50,
            'status' => ProductStatus::Active->value,
        ], apiHeaders());

        $response->assertCreated();

        Event::assertDispatched(ProductCreated::class, fn (ProductCreated $event): bool => $event->product->name === 'Event Test Product');
    });

    it('validates required and constrained product fields returning 422', function (): void {
        $response = $this->postJson('/api/products', [
            'name' => '',
            'price' => -10,
            'status' => 99,
            'category_ids' => [99999],
        ], apiHeaders());

        $response
            ->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed.',
                'data' => null,
            ])
            ->assertJsonStructure([
                'errors' => ['name', 'price', 'status', 'category_ids.0'],
            ]);
    });
});

describe('Showing, updating, and soft-deleting products', function (): void {
    it('shows a single product with categories', function (): void {
        $category = Category::factory()->create(['name' => 'Networking']);
        $product = Product::factory()->active()->create(['name' => 'Mesh Router']);
        $product->categories()->attach($category);

        $response = $this->getJson("/api/products/{$product->id}", apiHeaders());

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Product retrieved successfully.',
                'errors' => null,
            ])
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.categories.0.name', 'Networking');
    });

    it('returns custom 404 JSON when a product is not found or non-numeric', function (string $id): void {
        $response = $this->getJson("/api/products/{$id}", apiHeaders());

        $response
            ->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Product not found.',
                'data' => null,
                'errors' => [
                    'product' => ['The requested product could not be found.'],
                ],
            ]);
    })->with([
        'missing integer id' => ['999999'],
        'non-numeric id' => ['non-existent-slug'],
    ]);

    it('updates a product via PUT and PATCH', function (): void {
        $product = Product::factory()->active()->create([
            'name' => 'Initial Name',
            'price' => '50.00',
        ]);

        $putResponse = $this->putJson("/api/products/{$product->id}", [
            'name' => 'Updated Via PUT',
            'price' => 75.25,
            'status' => ProductStatus::Inactive->value,
        ], apiHeaders());

        $putResponse
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Via PUT')
            ->assertJsonPath('data.price', 75.25)
            ->assertJsonPath('data.status', 0);

        $patchResponse = $this->patchJson("/api/products/{$product->id}", [
            'name' => 'Patched Name',
        ], apiHeaders());

        $patchResponse
            ->assertOk()
            ->assertJsonPath('data.name', 'Patched Name')
            ->assertJsonPath('data.price', 75.25);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Patched Name',
            'status' => ProductStatus::Inactive->value,
        ]);
    });

    it('soft deletes a product and logs deletion metadata securely', function (): void {
        $product = Product::factory()->active()->create(['name' => 'Disposable Product']);

        Log::shouldReceive('info')
            ->once()
            ->withArgs(function (string $message, array $context) use ($product): bool {
                return $message === 'Product soft deleted.'
                    && $context['product_id'] === $product->id
                    && isset($context['deleted_at']);
            });

        $response = $this->deleteJson("/api/products/{$product->id}", [], apiHeaders());

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Product deleted successfully.',
                'data' => null,
                'errors' => null,
            ]);

        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $this->getJson("/api/products/{$product->id}", apiHeaders())
            ->assertNotFound();
    });
});

describe('Assigning categories to a product', function (): void {
    it('syncs categories to a product and returns the updated product resource', function (): void {
        $catA = Category::factory()->create(['name' => 'Category A']);
        $catB = Category::factory()->create(['name' => 'Category B']);
        $catC = Category::factory()->create(['name' => 'Category C']);
        $product = Product::factory()->create();
        $product->categories()->attach($catA);

        $response = $this->postJson("/api/products/{$product->id}/categories", [
            'category_ids' => [$catB->id, $catC->id],
        ], apiHeaders());

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Product categories updated successfully.',
                'errors' => null,
            ])
            ->assertJsonCount(2, 'data.categories');

        $this->assertDatabaseMissing('product_categories', [
            'product_id' => $product->id,
            'category_id' => $catA->id,
        ]);
        $this->assertDatabaseHas('product_categories', [
            'product_id' => $product->id,
            'category_id' => $catB->id,
        ]);
    });

    it('validates category_ids presence and existence when assigning categories', function (): void {
        $product = Product::factory()->create();

        $missingResponse = $this->postJson("/api/products/{$product->id}/categories", [], apiHeaders());
        $missingResponse->assertUnprocessable()->assertJsonStructure(['errors' => ['category_ids']]);

        $invalidResponse = $this->postJson("/api/products/{$product->id}/categories", [
            'category_ids' => [999999],
        ], apiHeaders());
        $invalidResponse->assertUnprocessable()->assertJsonStructure(['errors' => ['category_ids.0']]);
    });
});

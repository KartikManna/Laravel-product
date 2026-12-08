<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Events\ProductCreated;
use App\Exceptions\ProductNotFoundException;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Encapsulates product catalog business logic, caching, and persistence.
 */
class ProductService
{
    public function __construct(
        private readonly ProductCacheService $cacheService,
    ) {}

    /**
     * Retrieve a paginated, filtered, and cached list of products.
     *
     * @param  array<string, mixed>  $filters
     * @return array{items: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function listProducts(array $filters): array
    {
        $search = isset($filters['search']) ? trim((string) $filters['search']) : null;
        $search = $search === '' ? null : $search;

        $status = ProductStatus::tryFromInput(
            isset($filters['status']) ? (string) $filters['status'] : null
        );

        $categoryId = isset($filters['category_id']) ? (int) $filters['category_id'] : null;
        $perPage = isset($filters['per_page']) ? max(1, min(100, (int) $filters['per_page'])) : 15;
        $page = isset($filters['page']) ? max(1, (int) $filters['page']) : 1;

        $cacheKeyParams = [
            'search' => $search,
            'status' => $status?->value,
            'category_id' => $categoryId,
            'per_page' => $perPage,
            'page' => $page,
        ];

        return $this->cacheService->rememberList($cacheKeyParams, function () use ($search, $status, $categoryId, $perPage, $page): array {
            $query = Product::query()
                ->with('categories')
                ->newest()
                ->search($search);

            if ($status === ProductStatus::Active) {
                $query->active();
            } elseif ($status === ProductStatus::Inactive) {
                $query->inactive();
            }

            if ($categoryId !== null) {
                $query->whereHas('categories', fn ($categoryQuery) => $categoryQuery->where('categories.id', $categoryId));
            }

            $paginator = $query->paginate($perPage, ['*'], 'page', $page);

            /** @var list<array<string, mixed>> $items */
            $items = array_values(
                ProductResource::collection($paginator->items())
                    ->toResponse(request())
                    ->getData(true)['data'] ?? []
            );

            return [
                'items' => $items,
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                ],
            ];
        });
    }

    /**
     * Find a single product with categories or throw a custom 404 exception.
     *
     * @throws ProductNotFoundException
     */
    public function findOrFail(int $productId): Product
    {
        $product = Product::query()
            ->with('categories')
            ->find($productId);

        if ($product === null) {
            throw new ProductNotFoundException($productId);
        }

        return $product;
    }

    /**
     * Create a new product, optionally assign categories, and dispatch creation event.
     *
     * @param  array<string, mixed>  $data
     */
    public function createProduct(array $data): Product
    {
        $product = DB::transaction(function () use ($data): Product {
            $attributes = Arr::only($data, ['name', 'price', 'description', 'status']);

            $product = Product::query()->create($attributes);

            if (isset($data['category_ids']) && is_array($data['category_ids'])) {
                $product->categories()->sync($data['category_ids']);
            }

            $product->load('categories');

            ProductCreated::dispatch($product);

            return $product;
        });

        return $product;
    }

    /**
     * Update an existing product and invalidate cached lists when categories change.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProduct(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $attributes = Arr::only($data, ['name', 'price', 'description', 'status']);

            if ($attributes !== []) {
                $product->update($attributes);
            }

            if (array_key_exists('category_ids', $data) && is_array($data['category_ids'])) {
                $product->categories()->sync($data['category_ids']);
                $this->cacheService->invalidate();
            }

            return $product->load('categories');
        });
    }

    /**
     * Soft delete the specified product.
     */
    public function deleteProduct(Product $product): void
    {
        $product->delete();
    }

    /**
     * Synchronize categories assigned to a product and invalidate product list caches.
     *
     * @param  list<int>  $categoryIds
     */
    public function assignCategories(Product $product, array $categoryIds): Product
    {
        $product->categories()->sync($categoryIds);
        $this->cacheService->invalidate();

        return $product->load('categories');
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ProductNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignProductCategoriesRequest;
use App\Http\Requests\ListProductsRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Handles REST API operations for products and their category assignments.
 */
class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
    ) {}

    /**
     * List paginated products with optional search, status, and category filters.
     */
    public function index(ListProductsRequest $request): JsonResponse
    {
        $result = $this->productService->listProducts($request->validated());

        return ApiResponse::success(
            data: $result['items'],
            message: 'Products retrieved successfully.',
            meta: $result['meta'],
        );
    }

    /**
     * Create a new product.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->createProduct($request->validated());

        return ApiResponse::created(
            data: new ProductResource($product),
            message: 'Product created successfully.',
        );
    }

    /**
     * Display a single product by ID.
     *
     * @throws ProductNotFoundException
     */
    public function show(string $id): JsonResponse
    {
        $product = $this->resolveProduct($id);

        return ApiResponse::success(
            data: new ProductResource($product),
            message: 'Product retrieved successfully.',
        );
    }

    /**
     * Update an existing product by ID.
     *
     * @throws ProductNotFoundException
     */
    public function update(UpdateProductRequest $request, string $id): JsonResponse
    {
        $product = $this->resolveProduct($id);
        $updated = $this->productService->updateProduct($product, $request->validated());

        return ApiResponse::success(
            data: new ProductResource($updated),
            message: 'Product updated successfully.',
        );
    }

    /**
     * Soft delete a product by ID.
     *
     * @throws ProductNotFoundException
     */
    public function destroy(string $id): JsonResponse
    {
        $product = $this->resolveProduct($id);
        $this->productService->deleteProduct($product);

        return ApiResponse::success(
            data: null,
            message: 'Product deleted successfully.',
        );
    }

    /**
     * Assign categories to an existing product.
     *
     * @throws ProductNotFoundException
     */
    public function assignCategories(AssignProductCategoriesRequest $request, string $id): JsonResponse
    {
        $product = $this->resolveProduct($id);

        /** @var list<int> $categoryIds */
        $categoryIds = array_map('intval', $request->validated('category_ids'));
        $updated = $this->productService->assignCategories($product, $categoryIds);

        return ApiResponse::success(
            data: new ProductResource($updated),
            message: 'Product categories updated successfully.',
        );
    }

    /**
     * Validate numeric route ID and resolve the product or throw ProductNotFoundException.
     *
     * @throws ProductNotFoundException
     */
    private function resolveProduct(string $id): Product
    {
        if (! ctype_digit($id)) {
            throw new ProductNotFoundException($id);
        }

        return $this->productService->findOrFail((int) $id);
    }
}

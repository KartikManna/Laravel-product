<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\ProductCacheService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Handles REST API operations for product categories.
 */
class CategoryController extends Controller
{
    public function __construct(
        private readonly ProductCacheService $cacheService,
    ) {}

    /**
     * List all available categories ordered alphabetically.
     */
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            data: CategoryResource::collection($categories),
            message: 'Categories retrieved successfully.',
        );
    }

    /**
     * Create a new category.
     */
    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::query()->create($request->validated());

        return ApiResponse::created(
            data: new CategoryResource($category),
            message: 'Category created successfully.',
        );
    }

    /**
     * Delete a category and invalidate cached product lists.
     */
    public function destroy(Category $category): JsonResponse
    {
        $category->delete();
        $this->cacheService->invalidate();

        return ApiResponse::success(
            data: null,
            message: 'Category deleted successfully.',
        );
    }

}


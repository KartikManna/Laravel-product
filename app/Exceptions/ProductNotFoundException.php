<?php

namespace App\Exceptions;

use App\Support\ApiResponse;
use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thrown when a requested product cannot be located.
 */
class ProductNotFoundException extends Exception implements ShouldntReport
{
    public function __construct(
        public readonly int|string|null $productId = null,
        string $message = 'Product not found.',
    ) {
        parent::__construct($message, 404);
    }

    /**
     * Render the exception as a standardized JSON 404 response.
     */
    public function render(Request $request): JsonResponse
    {
        return ApiResponse::error(
            message: $this->getMessage(),
            status: 404,
            errors: [
                'product' => ['The requested product could not be found.'],
            ],
        );
    }

    /**
     * Provide structured context if explicitly reported.
     *
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return [
            'product_id' => $this->productId,
        ];
    }
}

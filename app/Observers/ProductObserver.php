<?php

namespace App\Observers;

use App\Models\Product;
use App\Services\ProductCacheService;
use Illuminate\Support\Facades\Log;

/**
 * Observes Product lifecycle events to keep caches fresh and audit deletions.
 */
class ProductObserver
{
    public function __construct(
        private readonly ProductCacheService $cacheService,
    ) {}

    /**
     * Handle the Product "created" event.
     */
    public function created(Product $product): void
    {
        $this->cacheService->invalidate();
    }

    /**
     * Handle the Product "updated" event.
     */
    public function updated(Product $product): void
    {
        $this->cacheService->invalidate();
    }

    /**
     * Handle the Product "deleted" event.
     */
    public function deleted(Product $product): void
    {
        $this->cacheService->invalidate();

        Log::info('Product soft deleted.', [
            'product_id' => $product->id,
            'deleted_at' => ($product->deleted_at ?? now())->toIso8601String(),
        ]);
    }

    /**
     * Handle the Product "restored" event.
     */
    public function restored(Product $product): void
    {
        $this->cacheService->invalidate();
    }

    /**
     * Handle the Product "force deleted" event.
     */
    public function forceDeleted(Product $product): void
    {
        $this->cacheService->invalidate();

        Log::info('Product permanently deleted.', [
            'product_id' => $product->id,
            'deleted_at' => now()->toIso8601String(),
        ]);
    }
}

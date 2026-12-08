<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Observers\ProductObserver;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Product domain model.
 *
 * @property int $id
 * @property string $name
 * @property string $price
 * @property string|null $description
 * @property ProductStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Category> $categories
 *
 * @method static Builder<Product> active()
 * @method static Builder<Product> inactive()
 * @method static Builder<Product> withStatus(ProductStatus|int $status)
 * @method static Builder<Product> search(?string $term)
 * @method static Builder<Product> newest()
 */
#[ObservedBy([ProductObserver::class])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'price',
        'description',
        'status',
    ];

    /**
     * Default attribute values mirroring database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ProductStatus::Active->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'status' => ProductStatus::class,
        ];
    }

    /**
     * Categories assigned to this product.
     *
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_categories');
    }

    /**
     * Scope query to active products only.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Active->value);
    }

    /**
     * Scope query to inactive products only.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Inactive->value);
    }

    /**
     * Scope query by an explicit product status.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeWithStatus(Builder $query, ProductStatus|int $status): Builder
    {
        $resolved = $status instanceof ProductStatus ? $status->value : $status;

        return $query->where('status', $resolved);
    }

    /**
     * Scope query by partial product name match.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $trimmed = trim((string) $term);

        if ($trimmed === '') {
            return $query;
        }

        // Escape LIKE wildcards portably across SQLite, MySQL, and PostgreSQL.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmed);

        return $query->whereRaw("name LIKE ? ESCAPE '!'", ["%{$escaped}%"]);
    }

    /**
     * Scope query ordered from newest to oldest.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeNewest(Builder $query): Builder
    {
        return $query->orderByDesc('created_at')->orderByDesc('id');
    }
}

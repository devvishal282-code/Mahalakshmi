<?php

namespace App\Models;

use App\Models\Concerns\HasEncodedRouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasEncodedRouteKey, SoftDeletes;

    protected $fillable = [
        'category_id',
        'subcategory_id',
        'name',
        'description',
        'price',
        'stock_quantity',
        'image_path',
        'show_marketplace',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'show_marketplace' => 'boolean',
        ];
    }

    public function scopeVisibleInStorefront(Builder $query): Builder
    {
        return $query
            ->where('products.show_marketplace', true)
            ->where(function (Builder $categoryQuery): void {
                $categoryQuery
                    ->whereNull('products.category_id')
                    ->orWhereHas('category', function (Builder $query): void {
                        $query->where('status', 'active');
                    });
            })
            ->where(function (Builder $subcategoryQuery): void {
                $subcategoryQuery
                    ->whereNull('products.subcategory_id')
                    ->orWhereHas('subcategory', function (Builder $query): void {
                        $query->where('status', 'active');
                    });
            });
    }

    public function isVisibleInStorefront(): bool
    {
        return self::query()
            ->visibleInStorefront()
            ->whereKey($this->getKey())
            ->exists();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true)->oldestOfMany();
    }

    public function adminNotifications(): HasMany
    {
        return $this->hasMany(AdminNotification::class);
    }
}

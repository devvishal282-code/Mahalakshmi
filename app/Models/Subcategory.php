<?php

namespace App\Models;

use App\Models\Concerns\HasEncodedRouteKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'name', 'status'])]
class Subcategory extends Model
{
    use HasEncodedRouteKey, SoftDeletes;

    protected $fillable = [
        'category_id', 'name', 'status', 'created_at', 'updated_at',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function featuredProduct(): HasOne
    {
        return $this->hasOne(Product::class)
            ->visibleInStorefront()
            ->latestOfMany();
    }
}

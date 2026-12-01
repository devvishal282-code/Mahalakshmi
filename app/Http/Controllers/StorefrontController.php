<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StorefrontController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->where('status', 'active')
            ->whereHas('products', function (Builder $query): void {
                $query->visibleInStorefront();
            })
            ->with(['subcategories' => function (HasMany $query): void {
                $query
                    ->where('status', 'active')
                    ->whereHas('products', function (Builder $productQuery): void {
                        $productQuery->visibleInStorefront();
                    })
                    ->orderBy('name');
            }])
            ->orderBy('name')
            ->get();

        $categoryOptions = $categories
            ->map(fn (Category $category): array => $this->categoryExperience($category))
            ->values();

        return view('welcome', compact('categoryOptions'));
    }

    public function categories(Request $request): View
    {
        $activeCategories = Category::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $requestedCategoryKey = $request->string('category')->toString();
        $selectedCategory = $activeCategories->first(
            fn (Category $category): bool => Str::slug($category->name) === $requestedCategoryKey
        );

        if ($selectedCategory === null && $requestedCategoryKey === '') {
            $selectedCategory = $activeCategories->firstWhere(
                'id',
                $request->session()->get('storefront.selected_category_id')
            );
        }

        if ($selectedCategory !== null) {
            $request->session()->put('storefront.selected_category_id', $selectedCategory->id);
        }

        $subcategories = $selectedCategory
            ? Subcategory::query()
                ->where('category_id', $selectedCategory->id)
                ->where('status', 'active')
                ->with(['featuredProduct.primaryImage'])
                ->withCount(['products as available_products_count' => function (Builder $query): void {
                    $query->visibleInStorefront();
                }])
                ->orderBy('name')
                ->get(['id', 'category_id', 'name'])
            : collect();

        return view('categories.index', compact('selectedCategory', 'subcategories'));
    }

    public function categoryProducts(Request $request, Category $category): View
    {
        abort_unless($category->status === 'active', 404);

        return $this->productListing($request, $category);
    }

    public function subcategoryProducts(Request $request, Category $category, Subcategory $subcategory): View
    {
        abort_unless(
            $category->status === 'active'
                && $subcategory->status === 'active'
                && (int) $subcategory->category_id === (int) $category->id,
            404
        );

        return $this->productListing($request, $category, $subcategory);
    }

    public function show(Category $category): JsonResponse
    {
        abort_unless($category->status === 'active', 404);

        $products = $category->products()
            ->with(['category:id,name', 'subcategory:id,name', 'primaryImage'])
            ->visibleInStorefront()
            ->latest('products.created_at')
            ->orderByDesc('products.id')
            ->get();

        $subcategories = $category->subcategories()
            ->where('status', 'active')
            ->whereKey($products->pluck('subcategory_id')->filter()->unique())
            ->orderBy('name')
            ->get();

        $experience = $this->categoryExperience($category);
        $navigation = [
            'subcategories' => $subcategories
                ->map(fn (Subcategory $subcategory): array => [
                    'name' => $subcategory->name,
                    'url' => route('home').'#subcategory-'.$experience['key'].'--'.Str::slug($subcategory->name),
                ])
                ->values()
                ->all(),
        ];

        return response()->json([
            'category' => $experience,
            'html' => view('partials.category-shopping-content', compact(
                'category',
                'experience',
                'products',
                'subcategories'
            ))->render(),
            'navigation' => $navigation,
            'product_count' => $products->count(),
        ]);
    }

    /**
     * @return array{
     *     key: string,
     *     name: string,
     *     description: string,
     *     image: string,
     *     icon: string,
     *     theme: string,
     *     endpoint: string,
     *     selection_endpoint: string,
     *     subcategories: array<int, string>
     * }
     */
    private function categoryExperience(Category $category): array
    {
        $name = Str::lower($category->name);
        $key = Str::slug($category->name);

        $presentation = match (true) {
            Str::contains($name, ['jewellery', 'jwellery', 'jewelry', 'jewel']) => [
                'description' => 'Discover luminous pieces crafted to make everyday moments and celebrations feel extraordinary.',
                'image' => 'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?auto=format&fit=crop&w=1100&q=88',
                'icon' => 'fa-gem',
                'theme' => 'gold',
            ],
            Str::contains($name, ['dress', 'wear', 'kurta', 'saree', 'fashion']) => [
                'description' => 'Explore graceful silhouettes, rich textures and statement styles designed for every beautiful occasion.',
                'image' => 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=1100&q=88',
                'icon' => 'fa-shirt',
                'theme' => 'rose',
            ],
            default => [
                'description' => 'Explore a considered collection of beautiful pieces selected for your most memorable moments.',
                'image' => 'https://images.unsplash.com/photo-1581044777550-4cfa60707c03?auto=format&fit=crop&w=1100&q=88',
                'icon' => 'fa-wand-magic-sparkles',
                'theme' => 'wine',
            ],
        };

        return [
            'key' => $key,
            'name' => $category->name,
            'description' => $presentation['description'],
            'image' => $presentation['image'],
            'icon' => $presentation['icon'],
            'theme' => $presentation['theme'],
            'endpoint' => route('storefront.categories.show', $category),
            'selection_endpoint' => route('storefront.categories.selections.store', $category),
            'subcategories' => $category->relationLoaded('subcategories')
                ? $category->subcategories
                    ->map(fn ($subcategory): string => Str::slug($subcategory->name))
                    ->values()
                    ->all()
                : [],
        ];
    }

    private function productListing(
        Request $request,
        Category $category,
        ?Subcategory $subcategory = null
    ): View {
        $request->session()->put('storefront.selected_category_id', $category->id);

        $products = $category->products()
            ->visibleInStorefront()
            ->when(
                $subcategory,
                fn (Builder $query) => $query->where('products.subcategory_id', $subcategory->id)
            )
            ->with(['category:id,name', 'subcategory:id,name', 'primaryImage'])
            ->latest('products.created_at')
            ->orderByDesc('products.id')
            ->get();

        return view('categories.products', [
            'products' => $products,
            'selectedCategory' => $category,
            'selectedSubcategory' => $subcategory,
        ]);
    }
}

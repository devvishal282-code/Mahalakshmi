<?php

namespace App\Http\Controllers;

use App\Http\Requests\SelectStorefrontCategoryRequest;
use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StorefrontController extends Controller
{
    public function index(Request $request): View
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

        $selectedCategory = $categories->firstWhere(
            'id',
            $request->session()->get('storefront.selected_category_id'),
        );
        $selectedSubcategory = $selectedCategory?->subcategories->firstWhere(
            'id',
            $request->session()->get('storefront.selected_subcategory_id'),
        );

        if ($selectedCategory === null) {
            $request->session()->forget([
                'storefront.selected_category_id',
                'storefront.selected_subcategory_id',
            ]);
        } elseif ($selectedSubcategory === null) {
            $request->session()->forget('storefront.selected_subcategory_id');
        }

        $initialSelection = [
            'category_key' => $selectedCategory ? Str::slug($selectedCategory->name) : null,
            'subcategory_key' => $selectedSubcategory ? Str::slug($selectedSubcategory->name) : 'all',
        ];

        return view('welcome', compact('categoryOptions', 'initialSelection'));
    }

    public function categories(Request $request): View|RedirectResponse
    {
        $activeCategories = Category::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $requestedCategoryKey = $request->string('category')->toString();

        if ($requestedCategoryKey !== '') {
            $legacyCategory = $activeCategories->first(
                fn (Category $category): bool => Str::slug($category->name) === $requestedCategoryKey,
            );

            if ($legacyCategory !== null) {
                $request->session()->put('storefront.selected_category_id', $legacyCategory->id);
                $request->session()->forget('storefront.selected_subcategory_id');
            }

            return redirect()->route('categories.index');
        }

        $selectedCategory = $activeCategories->firstWhere(
            'id',
            $request->session()->get('storefront.selected_category_id'),
        );

        if ($selectedCategory !== null) {
            $request->session()->put('storefront.selected_category_id', $selectedCategory->id);
        } else {
            $request->session()->forget([
                'storefront.selected_category_id',
                'storefront.selected_subcategory_id',
            ]);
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

    public function show(SelectStorefrontCategoryRequest $request): JsonResponse
    {
        $category = $request->selectedCategory();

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
     *     value: string,
     *     endpoint: string,
     *     selection_endpoint: string,
     *     subcategories: array<int, array{key: string, value: string}>
     * }
     */
    private function categoryExperience(Category $category): array
    {
        $name = Str::lower($category->name);
        $key = Str::slug($category->name);

        $presentation = match (true) {
            Str::contains($name, ['jewellery', 'jwellery', 'jewelry', 'jewel']) => [
                'description' => 'Discover luminous pieces crafted to make everyday moments and celebrations feel extraordinary.',
                'image' => asset('images/storefront/category-jewellery.jpg'),
                'icon' => 'fa-gem',
                'theme' => 'gold',
            ],
            Str::contains($name, ['dress', 'wear', 'kurta', 'saree', 'fashion']) => [
                'description' => 'Explore graceful silhouettes, rich textures and statement styles designed for every beautiful occasion.',
                'image' => asset('images/storefront/graceful-silhouette.jpg'),
                'icon' => 'fa-shirt',
                'theme' => 'rose',
            ],
            default => [
                'description' => 'Explore a considered collection of beautiful pieces selected for your most memorable moments.',
                'image' => asset('images/storefront/look-modern-heirloom.jpg'),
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
            'value' => $category->getRouteKey(),
            'endpoint' => route('storefront.categories.show'),
            'selection_endpoint' => route('storefront.categories.selections.store'),
            'subcategories' => $category->relationLoaded('subcategories')
                ? $category->subcategories
                    ->map(fn (Subcategory $subcategory): array => [
                        'key' => Str::slug($subcategory->name),
                        'value' => $subcategory->getRouteKey(),
                    ])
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

        if ($subcategory !== null) {
            $request->session()->put('storefront.selected_subcategory_id', $subcategory->id);
        } else {
            $request->session()->forget('storefront.selected_subcategory_id');
        }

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

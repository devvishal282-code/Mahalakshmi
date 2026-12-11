<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\Subcategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CollectionController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $collections = Collection::query()
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        foreach ($collections as $collection) {
            $collection->setAttribute('image_url', $this->collectionImageUrl($collection->image_path));
        }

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
                $legacySubcategory = Subcategory::query()
                    ->where('category_id', $legacyCategory->id)
                    ->where('status', 'active')
                    ->get(['id', 'name'])
                    ->first(
                        fn (Subcategory $subcategory): bool => Str::slug($subcategory->name) === $request->string('subcategory')->toString(),
                    );

                if ($legacySubcategory !== null) {
                    $request->session()->put('storefront.selected_subcategory_id', $legacySubcategory->id);
                } else {
                    $request->session()->forget('storefront.selected_subcategory_id');
                }
            }

            return redirect()->route('collections.index');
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

        $selectedSubcategoryId = $request->session()->get('storefront.selected_subcategory_id');
        $selectedSubcategory = $selectedCategory && $selectedSubcategoryId !== null
            ? Subcategory::query()
                ->where('category_id', $selectedCategory->id)
                ->where('status', 'active')
                ->find($selectedSubcategoryId, ['id', 'name'])
            : null;

        if ($selectedSubcategory === null) {
            $request->session()->forget('storefront.selected_subcategory_id');
        }

        $products = Product::query()
            ->visibleInStorefront()
            ->when(
                $selectedCategory,
                fn ($query) => $query->where('products.category_id', $selectedCategory->id)
            )
            ->when(
                $selectedSubcategory,
                fn ($query) => $query->where('products.subcategory_id', $selectedSubcategory->id)
            )
            ->with(['category:id,name', 'subcategory:id,name', 'primaryImage'])
            ->latest('products.created_at')
            ->orderByDesc('products.id')
            ->get();

        return view('collections.index', compact(
            'collections',
            'products',
            'selectedCategory',
            'selectedSubcategory'
        ));
    }

    private function collectionImageUrl(?string $imagePath): ?string
    {
        if ($imagePath === null || trim($imagePath) === '') {
            return null;
        }

        if (Str::startsWith($imagePath, ['http://', 'https://'])) {
            return $imagePath;
        }

        if (Str::startsWith($imagePath, 'images/')) {
            return asset($imagePath);
        }

        return asset('storage/'.$imagePath);
    }

    public function festiveFavorites(): View
    {
        return view('festive-favorites');
    }

    public function festiveFavoritesCollection(): View
    {
        return $this->collectionPage('collections.festive-favorites');
    }

    public function coordSets(): View
    {
        return $this->collectionPage('collections.coord-sets');
    }

    public function designerKurtas(): View
    {
        return $this->collectionPage('collections.designer-kurtas');
    }

    public function weddingEdit(): View
    {
        return $this->collectionPage('collections.wedding-edit');
    }

    public function autumnEdit(): View
    {
        return $this->collectionPage('collections.autumn-edit');
    }

    public function everydayElegance(): View
    {
        return $this->collectionPage('collections.everyday-elegance');
    }

    public function pastelStories(): View
    {
        return $this->collectionPage('collections.pastel-stories');
    }

    public function justAdded(): View
    {
        return $this->collectionPage('collections.just-added');
    }

    public function ethnicWear(): View
    {
        return $this->collectionPage('collections.ethnic-wear');
    }

    public function cordSet(): View
    {
        return $this->collectionPage('collections.cord-set');
    }

    public function gown(): View
    {
        return $this->collectionPage('collections.gown');
    }

    public function indoWestern(): View
    {
        return $this->collectionPage('collections.indo-western');
    }

    public function fusionWear(): View
    {
        return $this->collectionPage('collections.fusion-wear');
    }

    private function collectionPage(string $routeName): View
    {
        $collection = Collection::query()
            ->where('route_name', $routeName)
            ->where('status', 'active')
            ->firstOrFail();

        $products = $collection->products()
            ->visibleInStorefront()
            ->with(['category:id,name', 'subcategory:id,name', 'primaryImage'])
            ->latest('products.created_at')
            ->get();

        return view('collections.show', compact('collection', 'products'));
    }
}

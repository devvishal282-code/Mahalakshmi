<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StorefrontProductController extends Controller
{
    public function show(Request $request, Product $product): View
    {
        abort_unless($product->isVisibleInStorefront(), 404);

        $product->load(['category:id,name', 'subcategory:id,name', 'collections:id,title,route_name', 'images']);

        if ($product->category_id !== null) {
            $request->session()->put('storefront.selected_category_id', $product->category_id);
        } else {
            $request->session()->forget([
                'storefront.selected_category_id',
                'storefront.selected_subcategory_id',
            ]);
        }

        if ($product->category_id !== null && $product->subcategory_id !== null) {
            $request->session()->put('storefront.selected_subcategory_id', $product->subcategory_id);
        } elseif ($product->category_id !== null) {
            $request->session()->forget('storefront.selected_subcategory_id');
        }

        $relatedProducts = Product::query()
            ->with(['category:id,name', 'subcategory:id,name', 'primaryImage'])
            ->whereKeyNot($product->id)
            ->visibleInStorefront()
            ->when(
                $product->category_id,
                fn ($query) => $query->where('category_id', $product->category_id)
            )
            ->when(
                $product->subcategory_id,
                fn ($query) => $query->where('subcategory_id', $product->subcategory_id)
            )
            ->latest()
            ->limit(4)
            ->get();

        return view('products.show', compact('product', 'relatedProducts'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\SelectStorefrontCategoryRequest;
use App\Models\AdminNotification;
use Illuminate\Http\JsonResponse;

class CategorySelectionController extends Controller
{
    public function store(SelectStorefrontCategoryRequest $request): JsonResponse
    {
        $category = $request->selectedCategory();
        $subcategory = $request->selectedSubcategory($category);
        $previousCategoryId = $request->session()->get('storefront.selected_category_id');

        $request->session()->put('storefront.selected_category_id', $category->id);

        if ($subcategory !== null) {
            $request->session()->put('storefront.selected_subcategory_id', $subcategory->id);
        } else {
            $request->session()->forget('storefront.selected_subcategory_id');
        }

        if ((int) $previousCategoryId !== (int) $category->id) {
            AdminNotification::query()->create([
                'type' => 'category_selection',
                'title' => 'Category selected',
                'message' => "A customer selected {$category->name} from the choose-category popup.",
                'data' => [
                    'category_name' => $category->name,
                    'category_url' => route('home'),
                ],
            ]);
        }

        return response()->json([
            'message' => 'Category selection recorded.',
            'category' => $category->name,
            'subcategory' => $subcategory?->name,
        ], 201);
    }
}

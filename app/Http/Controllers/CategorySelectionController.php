<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategorySelectionController extends Controller
{
    public function store(Request $request, Category $category): JsonResponse
    {
        abort_unless($category->status === 'active', 404);

        $request->session()->put('storefront.selected_category_id', $category->id);

        AdminNotification::query()->create([
            'type' => 'category_selection',
            'title' => 'Category selected',
            'message' => "A customer selected {$category->name} from the choose-category popup.",
            'data' => [
                'category_name' => $category->name,
                'category_url' => route('home').'#category-'.$category->getRouteKey(),
            ],
        ]);

        return response()->json(['message' => 'Category selection recorded.'], 201);
    }
}

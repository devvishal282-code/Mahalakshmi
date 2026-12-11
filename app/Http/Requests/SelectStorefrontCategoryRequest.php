<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SelectStorefrontCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:1024'],
            'subcategory' => ['nullable', 'string', 'max:1024'],
        ];
    }

    public function selectedCategory(): Category
    {
        $category = (new Category)->resolveRouteBinding($this->string('category')->toString());

        abort_unless($category instanceof Category && $category->status === 'active', 404);

        return $category;
    }

    public function selectedSubcategory(Category $category): ?Subcategory
    {
        $encodedSubcategory = $this->string('subcategory')->toString();

        if ($encodedSubcategory === '') {
            return null;
        }

        $subcategory = (new Subcategory)->resolveRouteBinding($encodedSubcategory);

        abort_unless(
            $subcategory instanceof Subcategory
                && $subcategory->status === 'active'
                && (int) $subcategory->category_id === (int) $category->id,
            404,
        );

        return $subcategory;
    }
}

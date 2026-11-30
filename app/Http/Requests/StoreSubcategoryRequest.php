<?php

namespace App\Http\Requests;

use App\Models\Subcategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubcategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        $subcategory = $this->route('subcategory');
        $uniqueName = Rule::unique('subcategories', 'name')
            ->where(fn ($query) => $query->where('category_id', $this->input('category_id')));

        if ($subcategory instanceof Subcategory) {
            $uniqueName->ignore($subcategory);
        }

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'status' => ['required', Rule::in(['active', 'draft'])],
        ];
    }
}

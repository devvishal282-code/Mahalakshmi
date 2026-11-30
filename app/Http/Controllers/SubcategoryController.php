<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubcategoryRequest;
use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubcategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.subcategories.index');
    }

    public function data(Request $request): JsonResponse
    {
        $draw = max(0, $request->integer('draw', 1));
        $start = max(0, $request->integer('start', 0));
        $length = min(100, max(1, $request->integer('length', 10)));
        $search = trim($request->string('search.value')->toString());

        $query = Subcategory::query()
            ->with('category')
            ->withCount(['products as products_count']);
        $totalRecords = (clone $query)->count();

        if ($search !== '') {
            $query->where(function ($subcategoryQuery) use ($search): void {
                $subcategoryQuery
                    ->where('subcategories.name', 'LIKE', "%{$search}%")
                    ->orWhereHas('category', function ($categoryQuery) use ($search): void {
                        $categoryQuery->where('name', 'LIKE', "%{$search}%");
                    })
                    ->orWhere('subcategories.status', 'LIKE', "%{$search}%");
            });
        }

        $filteredRecords = (clone $query)->count();
        $columnIndex = $request->integer('order.0.column', -1);
        $columnName = $request->input("columns.{$columnIndex}.data");
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $sortableColumns = [
            'name' => 'subcategories.name',
            'category_name' => 'category_name',
            'status' => 'subcategories.status',
            'products_count' => 'products_count',
            'created_at' => 'subcategories.created_at',
        ];

        if ($columnName === 'category_name') {
            $query->orderBy(
                Category::query()
                    ->select('categories.name')
                    ->whereColumn('categories.id', 'subcategories.category_id'),
                $direction,
            );
        } elseif (is_string($columnName) && isset($sortableColumns[$columnName])) {
            $query->orderBy($sortableColumns[$columnName], $direction);
        } else {
            $query->orderByDesc('subcategories.id');
        }

        $subcategories = $query
            ->skip($start)
            ->take($length)
            ->get(['subcategories.id', 'subcategories.category_id', 'subcategories.name', 'subcategories.status', 'subcategories.created_at']);

        $subcategoryData = $subcategories->map(function (Subcategory $subcategory): array {
            $editUrl = e(route('admin.subcategories.edit', $subcategory));
            $deleteUrl = e(route('admin.subcategories.destroy', $subcategory));

            return [
                'name' => $subcategory->name,
                'category_name' => $subcategory->category?->name ?? '—',
                'status' => $subcategory->status,
                'products_count' => $subcategory->products_count,
                'created_at' => $subcategory->created_at?->format('d M Y') ?? '-',
                'actions' => '<button class="act-btn me-2 editSubcategory" type="button" data-url="'.$editUrl.'" aria-label="Edit '.e($subcategory->name).'" title="Edit subcategory"><i class="fa-solid fa-edit" aria-hidden="true"></i></button>'
                    .'<button class="act-btn del deleteSubcategory border-0 bg-transparent" type="button" data-url="'.$deleteUrl.'" aria-label="Delete '.e($subcategory->name).'" title="Delete subcategory"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>',
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $subcategoryData,
        ]);
    }

    public function create(): JsonResponse
    {
        return $this->formResponse(null);
    }

    public function store(StoreSubcategoryRequest $request): JsonResponse|RedirectResponse
    {
        Subcategory::create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Subcategory added successfully.',
            ], 201);
        }

        return redirect()
            ->route('admin.subcategories.index')
            ->with('status', 'Subcategory added successfully.');
    }

    public function edit(Subcategory $subcategory): JsonResponse
    {
        return $this->formResponse($subcategory);
    }

    public function update(StoreSubcategoryRequest $request, Subcategory $subcategory): JsonResponse|RedirectResponse
    {
        $subcategory->update($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Subcategory updated successfully.',
            ]);
        }

        return redirect()
            ->route('admin.subcategories.index')
            ->with('status', 'Subcategory updated successfully.');
    }

    public function destroy(Request $request, Subcategory $subcategory): JsonResponse|RedirectResponse
    {
        $subcategory->products()->update(['subcategory_id' => null]);
        $subcategory->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Subcategory deleted successfully.',
            ]);
        }

        return redirect()
            ->route('admin.subcategories.index')
            ->with('status', 'Subcategory deleted successfully.');
    }

    /** @return Collection<int, Category> */
    private function parentCategories(): Collection
    {
        return Category::query()
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
    }

    private function formResponse(?Subcategory $subcategory): JsonResponse
    {
        return response()->json([
            'title' => $subcategory ? 'Edit Subcategory' : 'Add Subcategory',
            'html' => view('admin.subcategories._form', [
                'subcategory' => $subcategory,
                'categories' => $this->parentCategories(),
            ])->render(),
        ]);
    }
}

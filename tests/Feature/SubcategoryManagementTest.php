<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function subcategoryAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    return $admin;
}

it('keeps subcategory management inside the admin master section and loads popup forms', function () {
    $admin = subcategoryAdmin();

    $this->actingAs($admin)
        ->get(route('admin.subcategories.index'))
        ->assertOk()
        ->assertSee('Subcategories')
        ->assertSee('Add Subcategory')
        ->assertSee('subcategory-modal');

    $this->getJson(route('admin.subcategories.create'))
        ->assertOk()
        ->assertJsonPath('title', 'Add Subcategory')
        ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'subcategory-form'));
});

it('creates a subcategory in its own table with a category relation', function () {
    $admin = subcategoryAdmin();
    $category = Category::create(['name' => 'Dresses', 'status' => 'active']);

    $this->actingAs($admin)
        ->postJson(route('admin.subcategories.store'), [
            'category_id' => $category->id,
            'name' => 'Sarees',
            'status' => 'active',
        ])
        ->assertCreated();

    $this->assertDatabaseHas('subcategories', [
        'category_id' => $category->id,
        'name' => 'Sarees',
        'status' => 'active',
    ]);
});

it('rejects duplicate subcategory names under the same category', function () {
    $admin = subcategoryAdmin();
    $category = Category::create(['name' => 'Dresses', 'status' => 'active']);
    Subcategory::create(['category_id' => $category->id, 'name' => 'Sarees', 'status' => 'active']);

    $this->actingAs($admin)
        ->postJson(route('admin.subcategories.store'), [
            'category_id' => $category->id,
            'name' => 'Sarees',
            'status' => 'active',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
});

it('returns the category and product count in subcategory data', function () {
    $admin = subcategoryAdmin();
    $category = Category::create(['name' => 'Jewellery', 'status' => 'active']);
    $subcategory = Subcategory::create(['category_id' => $category->id, 'name' => 'Earrings', 'status' => 'active']);
    Product::create([
        'category_id' => $category->id,
        'subcategory_id' => $subcategory->id,
        'name' => 'Gold Earrings',
        'price' => 999,
        'stock_quantity' => 2,
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.subcategories.data', ['length' => 10]))
        ->assertOk()
        ->assertJsonPath('recordsTotal', 1)
        ->assertJsonPath('data.0.name', 'Earrings')
        ->assertJsonPath('data.0.category_name', 'Jewellery')
        ->assertJsonPath('data.0.products_count', 1);
});

it('clears product assignments when a subcategory is deleted', function () {
    $admin = subcategoryAdmin();
    $category = Category::create(['name' => 'Dresses', 'status' => 'active']);
    $subcategory = Subcategory::create(['category_id' => $category->id, 'name' => 'Kurtis', 'status' => 'active']);
    $product = Product::create([
        'category_id' => $category->id,
        'subcategory_id' => $subcategory->id,
        'name' => 'Cotton Kurti',
        'price' => 1299,
        'stock_quantity' => 1,
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->deleteJson(route('admin.subcategories.destroy', $subcategory))
        ->assertOk();

    $this->assertSoftDeleted('subcategories', ['id' => $subcategory->id]);
    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'category_id' => $category->id,
        'subcategory_id' => null,
    ]);
});

it('does not delete a category while it still has subcategories', function () {
    $admin = subcategoryAdmin();
    $category = Category::create(['name' => 'Jewellery', 'status' => 'active']);
    Subcategory::create(['category_id' => $category->id, 'name' => 'Rings', 'status' => 'active']);

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $category))
        ->assertSessionHasErrors('category');

    $this->assertDatabaseHas('categories', ['id' => $category->id]);
});

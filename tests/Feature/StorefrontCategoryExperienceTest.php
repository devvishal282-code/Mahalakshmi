<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Subcategory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

it('renders the required category selector and navbar switch control', function () {
    $dresses = Category::query()->create(['name' => 'Dresses', 'status' => 'active']);
    $jewellery = Category::query()->create(['name' => 'Jwellery', 'status' => 'active']);

    Product::query()->create([
        'category_id' => $dresses->id,
        'name' => 'Celebration Dress',
        'price' => 2499,
        'show_marketplace' => true,
    ]);
    Product::query()->create([
        'category_id' => $jewellery->id,
        'name' => 'Pearl Earrings',
        'price' => 899,
        'show_marketplace' => true,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-category-selector', false)
        ->assertSee('data-select-category="dresses"', false)
        ->assertSee('data-select-category="jwellery"', false)
        ->assertSee('data-category-switcher', false)
        ->assertSee('data-category-switch-option="dresses"', false)
        ->assertSee('data-category-switch-option="jwellery"', false)
        ->assertSee('data-category-switcher-tip', false)
        ->assertSee('data-category-switcher-tip-dismiss', false)
        ->assertSee('Switch anytime')
        ->assertSee('data-nav-collections', false)
        ->assertDontSee('data-selected-new-arrivals-menu', false)
        ->assertDontSee('data-selected-subcategories-menu', false)
        ->assertSee(route('categories.index'), false)
        ->assertSee('>Categories</a>', false)
        ->assertDontSee('fa-bag-shopping', false)
        ->assertSee('category-experience-data', false)
        ->assertDontSee('#category-', false)
        ->assertDontSee('#subcategory-', false)
        ->assertDontSee('?category=', false)
        ->assertDontSee('All Collections')
        ->assertDontSee('The autumn edit')
        ->assertDontSee('Celebration Dress')
        ->assertDontSee('Pearl Earrings');

    $this->get(route('pages.about-us'))
        ->assertOk()
        ->assertSee('data-category-switcher', false)
        ->assertSee('data-category-switch-option="dresses"', false)
        ->assertSee('data-category-switch-option="jwellery"', false);
});

it('returns only marketplace products for the requested category', function () {
    $dresses = Category::query()->create(['name' => 'Dresses', 'status' => 'active']);
    $jewellery = Category::query()->create(['name' => 'Jwellery', 'status' => 'active']);

    Product::query()->create([
        'category_id' => $dresses->id,
        'name' => 'Visible Dress',
        'price' => 2499,
        'show_marketplace' => true,
    ]);
    Product::query()->create([
        'category_id' => $dresses->id,
        'name' => 'Hidden Dress',
        'price' => 1999,
        'show_marketplace' => false,
    ]);
    Product::query()->create([
        'category_id' => $jewellery->id,
        'name' => 'Other Category Necklace',
        'price' => 1499,
        'show_marketplace' => true,
    ]);

    $this->postJson(route('storefront.categories.show'), [
        'category' => $dresses->getRouteKey(),
    ])
        ->assertOk()
        ->assertJsonPath('category.name', 'Dresses')
        ->assertJsonPath('category.key', 'dresses')
        ->assertJsonPath('product_count', 1)
        ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'Visible Dress')
            && ! str_contains($html, 'Hidden Dress')
            && ! str_contains($html, 'Other Category Necklace'));
});

it('does not return products assigned to an inactive subcategory', function () {
    $category = Category::query()->create(['name' => 'Dresses', 'status' => 'active']);
    $activeSubcategory = Subcategory::query()->create([
        'category_id' => $category->id,
        'name' => 'Gowns',
        'status' => 'active',
    ]);
    $inactiveSubcategory = Subcategory::query()->create([
        'category_id' => $category->id,
        'name' => 'Archived Styles',
        'status' => 'inactive',
    ]);

    Product::query()->create([
        'category_id' => $category->id,
        'subcategory_id' => $activeSubcategory->id,
        'name' => 'Visible Gown',
        'price' => 3499,
        'show_marketplace' => true,
    ]);
    Product::query()->create([
        'category_id' => $category->id,
        'subcategory_id' => $inactiveSubcategory->id,
        'name' => 'Archived Gown',
        'price' => 2999,
        'show_marketplace' => true,
    ]);

    $this->postJson(route('storefront.categories.show'), [
        'category' => $category->getRouteKey(),
    ])
        ->assertOk()
        ->assertJsonPath('product_count', 1)
        ->assertJsonPath('navigation.subcategories.0.name', 'Gowns')
        ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'Visible Gown')
            && str_contains($html, 'data-subcategory-filter="gowns"')
            && ! str_contains($html, 'Archived Gown')
            && ! str_contains($html, 'archived-styles'));
});

it('returns every product for the selected category on one page', function () {
    $category = Category::query()->create(['name' => 'Dresses', 'status' => 'active']);

    foreach (range(1, 12) as $productNumber) {
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => "Product {$productNumber}",
            'price' => 1000 + $productNumber,
            'show_marketplace' => true,
        ]);
        $product->forceFill(['created_at' => now()->subMinutes(12 - $productNumber)])->save();
    }

    $this->postJson(route('storefront.categories.show'), [
        'category' => $category->getRouteKey(),
    ])
        ->assertOk()
        ->assertJsonPath('product_count', 12)
        ->assertJsonMissingPath('navigation.products')
        ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'Product 1')
            && str_contains($html, 'Product 12'));
});

it('shows only storefront products from the selected category on the collections page', function () {
    $category = Category::query()->create(['name' => 'Dresses', 'status' => 'active']);
    $jewellery = Category::query()->create(['name' => 'Jewellery', 'status' => 'active']);
    $gowns = Subcategory::query()->create([
        'category_id' => $category->id,
        'name' => 'Gowns',
        'status' => 'active',
    ]);
    $kurtas = Subcategory::query()->create([
        'category_id' => $category->id,
        'name' => 'Kurtas',
        'status' => 'active',
    ]);

    Product::query()->create([
        'category_id' => $category->id,
        'subcategory_id' => $gowns->id,
        'name' => 'Evening Gown',
        'price' => 3999,
        'show_marketplace' => true,
    ]);
    Product::query()->create([
        'category_id' => $category->id,
        'subcategory_id' => $kurtas->id,
        'name' => 'Hidden Kurta',
        'price' => 1999,
        'show_marketplace' => false,
    ]);
    Product::query()->create([
        'category_id' => $jewellery->id,
        'name' => 'Pearl Necklace',
        'price' => 2999,
        'show_marketplace' => true,
    ]);

    $this->postJson(route('storefront.categories.selections.store'), [
        'category' => $category->getRouteKey(),
    ])->assertCreated();

    $this->get(route('collections.index'))
        ->assertOk()
        ->assertSee('data-selected-category-key="dresses"', false)
        ->assertSee('data-catalog-subcategory-key="dresses--gowns"', false)
        ->assertSee('Evening Gown')
        ->assertDontSee('SELECTED CATEGORY')
        ->assertDontSee('Showing all available Dresses products.')
        ->assertDontSee('Hidden Kurta')
        ->assertDontSee('Pearl Necklace');
});

it('redirects a legacy category query to the clean storefront route', function (string $routeName) {
    $category = Category::query()->create(['name' => 'Dresses', 'status' => 'active']);

    $this->get(route($routeName, ['category' => 'dresses']))
        ->assertRedirect(route($routeName))
        ->assertSessionHas('storefront.selected_category_id', $category->id);
})->with([
    'collections page' => 'collections.index',
    'categories page' => 'categories.index',
]);

it('restores the selected category and subcategory from the server session on a clean home route', function () {
    $category = Category::query()->create(['name' => 'Dresses', 'status' => 'active']);
    $subcategory = Subcategory::query()->create([
        'category_id' => $category->id,
        'name' => 'Gowns',
        'status' => 'active',
    ]);
    Product::query()->create([
        'category_id' => $category->id,
        'subcategory_id' => $subcategory->id,
        'name' => 'Evening Gown',
        'price' => 3999,
        'show_marketplace' => true,
    ]);

    $this->postJson(route('storefront.categories.selections.store'), [
        'category' => $category->getRouteKey(),
        'subcategory' => $subcategory->getRouteKey(),
    ])->assertCreated();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('storefront-selection-data', false)
        ->assertSee('"category_key":"dresses"', false)
        ->assertSee('"subcategory_key":"gowns"', false)
        ->assertDontSee('#category-', false)
        ->assertDontSee('#subcategory-', false)
        ->assertDontSee('?category=', false);
});

it('validates the category selection request body', function () {
    $this->postJson(route('storefront.categories.selections.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('category');
});

it('renders image cards only for the selected category subcategories', function () {
    $category = Category::query()->create(['name' => 'Dresses', 'status' => 'active']);
    $jewellery = Category::query()->create(['name' => 'Jewellery', 'status' => 'active']);
    $gowns = Subcategory::query()->create([
        'category_id' => $category->id,
        'name' => 'Gowns',
        'status' => 'active',
    ]);
    Subcategory::query()->create([
        'category_id' => $category->id,
        'name' => 'Kurtas',
        'status' => 'active',
    ]);
    Subcategory::query()->create([
        'category_id' => $category->id,
        'name' => 'Archived Styles',
        'status' => 'inactive',
    ]);
    Subcategory::query()->create([
        'category_id' => $jewellery->id,
        'name' => 'Necklaces',
        'status' => 'active',
    ]);

    $product = Product::query()->create([
        'category_id' => $category->id,
        'subcategory_id' => $gowns->id,
        'name' => 'Evening Gown',
        'price' => 3999,
        'show_marketplace' => true,
    ]);
    ProductImage::query()->create([
        'product_id' => $product->id,
        'image_path' => 'catalog/evening-gown.webp',
        'is_primary' => true,
    ]);

    $this->postJson(route('storefront.categories.selections.store'), [
        'category' => $category->getRouteKey(),
    ])->assertCreated();

    $response = $this->get(route('categories.index'))
        ->assertOk()
        ->assertSee('data-selected-category-key="dresses"', false)
        ->assertSee('subcategory-card-grid', false)
        ->assertSee('subcategory-card-image', false)
        ->assertSee('/storage/catalog/evening-gown.webp', false)
        ->assertSee('Gowns')
        ->assertSee('Kurtas')
        ->assertDontSee('Archived Styles')
        ->assertDontSee('alt="Necklaces"', false)
        ->assertSessionHas('storefront.selected_category_id', $category->id);

    expect($response->getContent())
        ->toMatch('#href="'.preg_quote(url('/categories'), '#').'/[^/]+/products"#')
        ->toMatch('#href="'.preg_quote(url('/categories'), '#').'/[^/]+/subcategories/[^/]+/products"#');
});

it('shows matching products on dedicated category and subcategory pages', function () {
    $dresses = Category::query()->create(['name' => 'Dresses', 'status' => 'active']);
    $jewellery = Category::query()->create(['name' => 'Jewellery', 'status' => 'active']);
    $gowns = Subcategory::query()->create([
        'category_id' => $dresses->id,
        'name' => 'Gowns',
        'status' => 'active',
    ]);
    $kurtas = Subcategory::query()->create([
        'category_id' => $dresses->id,
        'name' => 'Kurtas',
        'status' => 'active',
    ]);

    $gown = Product::query()->create([
        'category_id' => $dresses->id,
        'subcategory_id' => $gowns->id,
        'name' => 'Celebration Gown',
        'price' => 3999,
        'show_marketplace' => true,
    ]);
    Product::query()->create([
        'category_id' => $dresses->id,
        'subcategory_id' => $kurtas->id,
        'name' => 'Silk Kurta',
        'price' => 2499,
        'show_marketplace' => true,
    ]);
    Product::query()->create([
        'category_id' => $jewellery->id,
        'name' => 'Pearl Necklace',
        'price' => 1899,
        'show_marketplace' => true,
    ]);

    $categoryResponse = $this->get(route('categories.products.index', $dresses))
        ->assertOk()
        ->assertSee('Celebration Gown')
        ->assertSee('Silk Kurta')
        ->assertDontSee('Pearl Necklace');

    expect($categoryResponse->getContent())
        ->toMatch('#href="'.preg_quote(url('/products'), '#').'/[^/]+"#');

    $subcategoryResponse = $this->get(route('categories.subcategories.products.index', [$dresses, $gowns]))
        ->assertOk()
        ->assertSee('Celebration Gown')
        ->assertDontSee('Silk Kurta')
        ->assertDontSee('Pearl Necklace');

    expect($subcategoryResponse->getContent())
        ->toMatch('#href="'.preg_quote(url('/products'), '#').'/[^/]+"#');

    $this->get(route('categories.subcategories.products.index', [$jewellery, $gowns]))
        ->assertNotFound();
});

it('returns 404 for an inactive category', function () {
    $category = Category::query()->create(['name' => 'Private Collection', 'status' => 'inactive']);

    $this->postJson(route('storefront.categories.show'), [
        'category' => $category->getRouteKey(),
    ])->assertNotFound();
});

it('uses the jewellery presentation for the configured Jwellery category spelling', function () {
    $jwellery = Category::query()->create(['name' => 'Jwellery', 'status' => 'active']);

    $this->postJson(route('storefront.categories.show'), [
        'category' => $jwellery->getRouteKey(),
    ])
        ->assertOk()
        ->assertJsonPath('category.theme', 'gold')
        ->assertJsonPath('category.icon', 'fa-gem');
});

it('returns a friendly empty state when an active category has no available products', function () {
    $category = Category::query()->create(['name' => 'Coming Soon', 'status' => 'active']);

    $this->postJson(route('storefront.categories.show'), [
        'category' => $category->getRouteKey(),
    ])
        ->assertOk()
        ->assertJsonPath('product_count', 0)
        ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'New pieces are coming soon'));
});

uses(LazilyRefreshDatabase::class);

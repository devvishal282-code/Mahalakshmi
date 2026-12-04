<?php

use App\Models\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function collectionAttributes(array $overrides = []): array
{
    return array_merge([
        'title' => 'Festive Favourites',
        'slug' => 'festive-favorites',
        'description' => 'Occasion-ready styles for every celebration.',
        'image_path' => 'https://example.test/festive.jpg',
        'image_alt' => 'Festive Indian outfit',
        'route_name' => 'collections.festive-favorites',
        'status' => 'active',
        'sort_order' => 1,
    ], $overrides);
}

it('renders active database collections and keeps draft collections hidden', function () {
    Collection::create(collectionAttributes());
    Collection::create(collectionAttributes([
        'title' => 'Hidden Draft Collection',
        'slug' => 'hidden-draft',
        'status' => 'draft',
        'sort_order' => 2,
    ]));

    $this->get(route('collections.index'))
        ->assertOk()
        ->assertSee('Festive Favourites')
        ->assertSee('Occasion-ready styles for every celebration.')
        ->assertDontSee('Hidden Draft Collection')
        ->assertSee('collections-index-grid', false);
});

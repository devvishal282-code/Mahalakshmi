@extends('layouts.app')

@section('title', 'All Collections | Mahalakshmi')

@section('content')
<main class="collections-index">
    <p class="eyebrow collection-page-eyebrow">DISCOVER MAHALAXMI</p>
    <h1 class="festive-page-title">Collections</h1>
    <p class="collection-page-description">Explore every available product from the category you selected.</p>

    <section
        class="collection-catalog collection-catalog--primary"
        aria-label="Selected category products"
        data-collection-catalog
        data-selected-category-key="{{ $selectedCategory ? \Illuminate\Support\Str::slug($selectedCategory->name) : '' }}"
        data-collections-url="{{ route('collections.index') }}"
    >
        <div class="product-grid collection-catalog-grid" data-collection-product-grid>
            @foreach ($products as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>

        <div class="category-empty-state" data-collection-empty @if ($products->isNotEmpty()) hidden @endif>
            <i class="fa-regular fa-gem" aria-hidden="true"></i>
            <h3>No products found</h3>
            <p>There are no available products in this selection right now.</p>
        </div>
    </section>

    {{-- <section class="curated-collections" aria-labelledby="curated-collections-title">
        <p class="eyebrow collection-page-eyebrow">EXPLORE MORE</p>
        <h2 id="curated-collections-title">Curated Collections</h2>
        <div class="collections-index-grid" aria-label="Curated collections">
            @forelse ($collections as $collection)
                @php($image = ['src' => $collection->image_url, 'alt' => $collection->image_alt ?: $collection->title])
                <article class="collection-index-card">
                    <img src="{{ $image['src'] }}" alt="{{ $image['alt'] }}">
                    <div class="collection-index-card-content">
                        <h3>{{ $collection->title }}</h3>
                        <p>{{ $collection->description }}</p>
                        <a class="button filled" href="{{ route($collection->route_name) }}">
                            Explore Collection <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </article>
            @empty
                <p>No collections are available right now.</p>
            @endforelse
        </div>
    </section> --}}
</main>
@endsection

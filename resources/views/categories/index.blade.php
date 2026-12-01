@extends('layouts.app')

@section('title', ($selectedCategory?->name ?? 'Categories').' | Mahalakshmi')

@section('content')
<main
    class="categories-page"
    data-category-directory
    data-selected-category-key="{{ $selectedCategory ? \Illuminate\Support\Str::slug($selectedCategory->name) : '' }}"
    data-categories-url="{{ route('categories.index') }}"
>
    <header class="categories-page-heading">
        <p class="eyebrow collection-page-eyebrow">SHOP YOUR WAY</p>
        <h1>{{ $selectedCategory?->name ?? 'Choose a category' }}</h1>
        <p>
            @if ($selectedCategory)
                Explore every {{ $selectedCategory->name }} subcategory and find the products made for you.
            @else
                Select your preferred category from the switcher above to explore its subcategories.
            @endif
        </p>
    </header>

    @if ($selectedCategory)
        <section class="subcategory-card-section" aria-labelledby="selected-category-subcategories">
            <div class="subcategory-card-section-heading">
                <div>
                    <p class="eyebrow">SELECTED CATEGORY</p>
                    <h2 id="selected-category-subcategories">{{ $selectedCategory->name }}</h2>
                </div>
                <a href="{{ route('categories.products.index', $selectedCategory) }}">
                    View all {{ $selectedCategory->name }} products
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>

            <div class="subcategory-card-grid">
                @forelse ($subcategories as $subcategory)
                    @php
                        $fallbackImage = asset('images/footer-bg.webp');
                        $featuredProduct = $subcategory->featuredProduct;
                        $legacyImagePath = $featuredProduct?->image_path;
                        $subcategoryImage = $featuredProduct?->primaryImage?->url()
                            ?? ($legacyImagePath
                                ? (\Illuminate\Support\Str::startsWith($legacyImagePath, ['http://', 'https://'])
                                    ? $legacyImagePath
                                    : asset('storage/'.ltrim($legacyImagePath, '/')))
                                : $fallbackImage);
                    @endphp
                    <a
                        class="subcategory-card"
                        href="{{ route('categories.subcategories.products.index', [$selectedCategory, $subcategory]) }}"
                    >
                        <span class="subcategory-card-image">
                            <img
                                src="{{ $subcategoryImage }}"
                                alt="{{ $subcategory->name }}"
                                loading="lazy"
                                onerror="this.onerror=null;this.src='{{ $fallbackImage }}';"
                            >
                            <span>{{ $subcategory->available_products_count }} {{ \Illuminate\Support\Str::plural('product', $subcategory->available_products_count) }}</span>
                        </span>
                        <span class="subcategory-card-body">
                            <span class="subcategory-card-copy">
                                <small>{{ $selectedCategory->name }}</small>
                                <strong>{{ $subcategory->name }}</strong>
                                <span>Explore all available products</span>
                            </span>
                            <i class="fa-solid fa-arrow-right subcategory-card-arrow" aria-hidden="true"></i>
                        </span>
                    </a>
                @empty
                    <div class="category-empty-state subcategory-empty-state">
                        <i class="fa-regular fa-gem" aria-hidden="true"></i>
                        <h2>Subcategories are coming soon</h2>
                        <p>New {{ $selectedCategory->name }} edits are being prepared. Please visit again shortly.</p>
                    </div>
                @endforelse
            </div>
        </section>
    @else
        <div class="category-empty-state">
            <i class="fa-solid fa-arrow-pointer" aria-hidden="true"></i>
            <h2>Select a category</h2>
            <p>Use the category switcher in the navigation bar to choose what you would like to shop.</p>
        </div>
    @endif
</main>
@endsection

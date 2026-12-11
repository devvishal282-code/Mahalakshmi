<div class="category-shopping-content" data-active-category="{{ $experience['key'] }}">
    <div class="category-collection-intro category-collection-intro--{{ $experience['theme'] }}">
        <div class="category-collection-copy">
            <span class="category-collection-icon" aria-hidden="true">
                <i class="fa-solid {{ $experience['icon'] }}"></i>
            </span>
            <p class="eyebrow">CURATED FOR YOU</p>
            <h2>{{ $category->name }}</h2>
            <p>{{ $experience['description'] }}</p>
            <span class="category-product-count">{{ $products->count() }} {{ \Illuminate\Support\Str::plural('piece', $products->count()) }} to explore</span>
        </div>
        <img src="{{ $experience['image'] }}" alt="Explore the {{ $category->name }} collection" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='{{ asset('images/footer-bg.webp') }}';">
    </div>

    @if ($subcategories->isNotEmpty())
        <div class="category-links category-subcategory-links" aria-label="Filter {{ $category->name }} products">
            <button type="button" class="active" data-subcategory-filter="all" aria-pressed="true">
                All {{ $category->name }}
            </button>
            @foreach ($subcategories as $subcategory)
                <button
                    type="button"
                    data-subcategory-filter="{{ \Illuminate\Support\Str::slug($subcategory->name) }}"
                    data-subcategory-value="{{ $subcategory->getRouteKey() }}"
                    aria-pressed="false"
                >
                    {{ $subcategory->name }}
                </button>
            @endforeach
        </div>
    @endif

    <div class="product-grid category-product-grid" data-category-product-grid>
        @foreach ($products as $product)
            @include('partials.product-card', ['product' => $product])
        @endforeach
    </div>

    <div class="category-empty-state" data-category-empty @if ($products->isNotEmpty()) hidden @endif>
        <i class="fa-regular fa-gem" aria-hidden="true"></i>
        <h3>New pieces are coming soon</h3>
        <p>This edit is being curated right now. Try another collection or visit again soon.</p>
    </div>

    <a class="button outline view-all" href="{{ route('collections.index') }}">View all products</a>
</div>

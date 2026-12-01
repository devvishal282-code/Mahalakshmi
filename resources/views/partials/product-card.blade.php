@php
    $fallbackImage = asset('images/footer-bg.webp');
    $legacyImagePath = $product->image_path;
    $imageUrl = $product->primaryImage?->url()
        ?? ($legacyImagePath
            ? (\Illuminate\Support\Str::startsWith($legacyImagePath, ['http://', 'https://'])
                ? $legacyImagePath
                : asset('storage/'.ltrim($legacyImagePath, '/')))
            : $fallbackImage);
    $productUrl = route('products.show', $product);
    $wishlistId = hash_hmac('sha256', (string) $product->id, config('app.key'));
    $catalogSubcategoryKey = $product->category && $product->subcategory
        ? \Illuminate\Support\Str::slug($product->category->name).'--'.\Illuminate\Support\Str::slug($product->subcategory->name)
        : 'uncategorized';
    $whatsAppUrl = 'https://wa.me/919825572454?text='.rawurlencode('Hello, I would like to know more about '.$product->name.'. '.$productUrl);
@endphp

<article
    class="product-card"
    data-category-id="{{ $product->category?->getRouteKey() }}"
    data-category-key="{{ $product->category ? \Illuminate\Support\Str::slug($product->category->name) : 'uncategorized' }}"
    data-subcategory-key="{{ $product->subcategory ? \Illuminate\Support\Str::slug($product->subcategory->name) : 'uncategorized' }}"
    data-catalog-subcategory-key="{{ $catalogSubcategoryKey }}"
    data-product-id="{{ $wishlistId }}"
    data-product-name="{{ $product->name }}"
    data-product-image="{{ $imageUrl }}"
    data-product-url="{{ $productUrl }}"
>
    <div class="product-image">
        <a href="{{ $productUrl }}" aria-label="View {{ $product->name }}">
            <img src="{{ $imageUrl }}" alt="{{ $product->name }}" onerror="this.onerror=null;this.src='{{ $fallbackImage }}';">
        </a>
        <button class="heart" type="button" aria-label="Add to wishlist"><i class="fa-regular fa-heart"></i></button>
        <span>
            {{ $product->category?->name ?? 'Collection' }}
            @if ($product->subcategory)
                · {{ $product->subcategory->name }}
            @endif
        </span>
    </div>
    <h3><a href="{{ $productUrl }}">{{ $product->name }}</a></h3>
    <p class="rating">₹{{ number_format((float) $product->price) }} <em>{{ $product->stock_quantity }} in stock</em></p>
    <a
        class="whatsapp"
        href="{{ $whatsAppUrl }}"
        target="_blank"
        rel="noopener"
        data-whatsapp-enquiry
        data-notification-url="{{ route('products.whatsapp-enquiries.store', $product) }}"
    ><i class="fa-brands fa-whatsapp"></i> Enquire via WhatsApp</a>
</article>

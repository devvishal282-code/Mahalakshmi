<main class="festive-page">
    <p class="eyebrow collection-page-eyebrow">MAHALAXMI COLLECTIONS</p>
    <h1 class="festive-page-title">{{ $title }}</h1>
    <p class="collection-page-description">{{ $description }}</p>

    @php($images = [
        ['src' => asset('images/storefront/festive-pink.jpg'), 'alt' => 'Elegant Indian outfit in a warm festive tone'],
        ['src' => asset('images/storefront/look-soft-textures.jpg'), 'alt' => 'Detailed Indian outfit with soft textures'],
        ['src' => asset('images/storefront/graceful-silhouette.jpg'), 'alt' => 'Contemporary Indian outfit with a graceful silhouette'],
        ['src' => asset('storage/videos/hero thumbai.png'), 'alt' => 'Ivory embroidered outfit with traditional jewellery'],
    ])
    <section class="festive-product-grid" aria-label="{{ $title }} collection">
        @foreach ($products as $index => $product)
            @php($image = $images[$index % count($images)])
            <article class="festive-product-card">
                <img src="{{ $image['src'] }}" alt="{{ $image['alt'] }}">
                <a class="festive-whatsapp" href="https://wa.me/919825572454?text={{ rawurlencode("I'm interested in the {$product}") }}">
                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Inquiry via WhatsApp
                </a>
                <button class="festive-wishlist heart" type="button" aria-label="Add {{ $product }} to wishlist">
                    <i class="fa-regular fa-heart" aria-hidden="true"></i> Wishlist
                </button>
                <h2>{{ $product }}</h2>
                <p class="festive-rating" aria-label="5 out of 5 stars">☆ ☆ ☆ ☆ ☆</p>
            </article>
        @endforeach
    </section>
</main>

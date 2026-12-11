@extends('layouts.app')

@section('title', 'Élan — Contemporary Indian Wear')

@section('content')
@if ($categoryOptions->isNotEmpty())
    <dialog class="category-selector" data-category-selector aria-labelledby="category-selector-title" aria-describedby="category-selector-description">
        <div class="category-selector-panel">
            <div class="category-selector-heading">
                <span class="category-selector-mark" aria-hidden="true"><i class="fa-solid fa-sparkles"></i></span>
                <p class="eyebrow">YOUR MAHALAXMI EXPERIENCE</p>
                <h2 id="category-selector-title">What would you love to explore?</h2>
                <p id="category-selector-description">Choose a collection to shape your shopping experience. You can switch anytime.</p>
            </div>

            <div class="category-selector-grid">
                @foreach ($categoryOptions as $option)
                    <button class="category-choice-card category-choice-card--{{ $option['theme'] }}" type="button" data-select-category="{{ $option['key'] }}">
                        <span class="category-choice-image">
                            <img src="{{ $option['image'] }}" alt="{{ $option['name'] }} collection" decoding="async" onerror="this.onerror=null;this.src='{{ asset('images/footer-bg.webp') }}';">
                            <span class="category-choice-icon" aria-hidden="true"><i class="fa-solid {{ $option['icon'] }}"></i></span>
                        </span>
                        <span class="category-choice-copy">
                            <strong>{{ $option['name'] }}</strong>
                            <span>{{ $option['description'] }}</span>
                            <span class="category-choice-action">Explore {{ $option['name'] }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                        </span>
                    </button>
                @endforeach
            </div>

            <p class="category-selector-error" data-category-selector-error role="alert" hidden></p>
        </div>
    </dialog>

    <script type="application/json" id="category-experience-data">@json($categoryOptions)</script>
    <script type="application/json" id="storefront-selection-data">@json($initialSelection)</script>
@endif

<main id="home">
    <section class="hero" aria-label="Festive collection">
        <video class="hero-video" muted loop playsinline preload="none" data-deferred-autoplay poster="{{ asset('images/storefront/graceful-silhouette.jpg') }}" aria-label="Woman walking in a meadow">
            <source data-src="{{ asset('storage/videos/hero-meadow.mp4') }}" type="video/mp4" />
        </video>
        <div class="hero-copy">
            <p data-category-hero-eyebrow>MAHALAXMI • THE ART OF LIVING BEAUTIFULLY</p>
            <h1 data-category-hero-title>Elegance in Every Detail.</h1>
            <p data-category-hero-description>Discover timeless ethnic fashion, exquisite jewellery, and beautiful décor crafted to celebrate every special moment.</p>
            <a class="button filled" href="{{ route('collections.index') }}">Shop now <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="scroll-hint"><span></span>Scroll to explore</div>
    </section>

    <section class="perks wrap" aria-label="Shopping benefits">
        <div><i class="fa-solid fa-truck-fast"></i>
            <p><strong>Free shipping</strong><small>Free shipping for all orders</small></p>
        </div>
        <div><i class="fa-solid fa-headphones"></i>
            <p><strong>Secure payment</strong><small>100% safe payment</small></p>
        </div>
        <div><i class="fa-regular fa-credit-card"></i>
            <p><strong>Easy returns</strong><small>15 days of purchase</small></p>
        </div>
        <div><i class="fa-regular fa-calendar"></i>
            <p><strong>Daily offer</strong><small>Instant discount all 10% off</small></p>
        </div>
        <div><i class="fa-solid fa-video"></i>
            <p><strong>Live video shopping</strong><small>See products live on a video call</small></p>
        </div>
    </section>

    @php
        $dressLooks = [
            ['title' => 'Teal Ivory Suit', 'video' => 'dress-product-1.mp4', 'poster' => 'dress-product-1-poster.jpg'],
            ['title' => 'Ruby Kurta Set', 'video' => 'dress-product-2.mp4', 'poster' => 'dress-product-2-poster.jpg'],
            ['title' => 'Sage Embroidered Set', 'video' => 'dress-product-3.mp4', 'poster' => 'dress-product-3-poster.jpg'],
            ['title' => 'Mustard Festive Anarkali', 'video' => 'dress-product-5.mp4', 'poster' => 'dress-product-5-poster.jpg'],
            ['title' => 'Midnight Check Kurta', 'video' => 'dress-product-6.mp4', 'poster' => 'dress-product-6-poster.jpg'],
            ['title' => 'Burgundy Embroidered Set', 'video' => 'dress-product-7.mp4', 'poster' => 'dress-product-7-poster.jpg'],
        ];
        $jewelleryLooks = [
            ['title' => 'Golden Heart Pendant', 'video' => 'jewellery-product-1.mp4', 'poster' => 'jewellery-product-1-poster.jpg'],
            ['title' => 'Floral Heritage Set', 'video' => 'jewellery-product-2.mp4', 'poster' => 'jewellery-product-2-poster.jpg'],
            ['title' => 'Temple Bridal Set', 'video' => 'jewellery-product-3.mp4', 'poster' => 'jewellery-product-3-poster.jpg'],
            ['title' => 'Ruby Halo Pendant', 'video' => 'jewellery-product-4.mp4', 'poster' => 'jewellery-product-4-poster.jpg'],
            ['title' => 'Rose-Gold Statement Set', 'video' => 'jewellery-product-5.mp4', 'poster' => 'jewellery-product-5-poster.jpg'],
            ['title' => 'Ruby Kundan Set', 'video' => 'jewellery-product-6.mp4', 'poster' => 'jewellery-product-6-poster.jpg'],
        ];
    @endphp

    <section class="looks wrap reveal" id="shop" data-category-look-section data-active-look-category="dresses">
        <div class="section-top">
            <div>
                <p class="eyebrow">NEW STYLE EVERYDAY</p>
                <h2>Made to be remembered</h2>
            </div>
        </div>
        <div class="look-strip" id="lookStrip">
            @foreach ($dressLooks as $index => $dressLook)
                @php($jewelleryLook = $jewelleryLooks[$index])
                <article
                    class="look-card video-card"
                    data-category-look-card
                    data-dresses-title="{{ $dressLook['title'] }}"
                    data-dresses-video="{{ asset('storage/videos/'.$dressLook['video']) }}"
                    data-dresses-poster="{{ asset('storage/videos/'.$dressLook['poster']) }}"
                    data-jewellery-title="{{ $jewelleryLook['title'] }}"
                    data-jewellery-video="{{ asset('storage/videos/'.$jewelleryLook['video']) }}"
                    data-jewellery-poster="{{ asset('storage/videos/'.$jewelleryLook['poster']) }}"
                >
                    <video
                        muted
                        loop
                        playsinline
                        preload="none"
                        data-deferred-autoplay
                        poster="{{ asset('storage/videos/'.$dressLook['poster']) }}"
                        aria-label="{{ $dressLook['title'] }}"
                    >
                        <source data-src="{{ asset('storage/videos/'.$dressLook['video']) }}" type="video/mp4">
                    </video>
                    <span data-category-look-title>{{ $dressLook['title'] }}</span>
                </article>
            @endforeach
        </div>
    </section>

    <section class="products wrap reveal category-experience" id="products" aria-live="polite">
        <div class="category-experience-shell" data-category-experience-shell>
            <div class="category-experience-content" data-category-experience-content>
                <div class="category-experience-placeholder">
                    <span aria-hidden="true"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                    @if ($categoryOptions->isNotEmpty())
                        <p class="eyebrow">A COLLECTION CHOSEN BY YOU</p>
                        <h2>Select your shopping world</h2>
                        <p>Choose a category to discover products curated around what you love.</p>
                    @else
                        <p class="eyebrow">NEW COLLECTIONS COMING SOON</p>
                        <h2>Something beautiful is on its way</h2>
                        <p>Our next edit is being curated. Please visit again soon.</p>
                    @endif
                </div>
            </div>

            <div class="category-transition-loader" data-category-loader hidden aria-hidden="true">
                <span class="category-loader-icon"><i class="fa-solid fa-gem"></i></span>
                <strong data-category-loader-title>Curating your collection</strong>
                <span data-category-loader-message>Finding pieces made for your moment…</span>
            </div>

            <p class="category-load-error" data-category-load-error role="alert" hidden></p>
        </div>
    </section>

    <section class="statement wrap reveal" id="story">
        <p class="eyebrow">THE ÉLAN WAY</p>
        <h2>Built different. Designed to lead.<br />Chosen to shine.</h2>
        <div class="statement-grid">
            <div><i class="fa-regular fa-gem"></i><strong>Unique &amp; trending designs</strong>
                <p>Original pieces for the moments you remember.</p>
            </div>
            <div><i class="fa-solid fa-wand-magic-sparkles"></i><strong>1000+ new styles every month</strong>
                <p>Fresh silhouettes, constantly evolving.</p>
            </div>
            <div><i class="fa-solid fa-heart"></i><strong>Premium designer collection</strong>
                <p>Thoughtful finishes in every thread.</p>
            </div>
            <div><i class="fa-solid fa-box-open"></i><strong>Easy shopping experience</strong>
                <p>Delivered with care, made effortless.</p>
            </div>
        </div>
    </section>

    <section class="editorial wrap reveal"><img src="{{ asset('storage/videos/hero thumbai.png') }}" alt="Woman wearing an ivory embroidered outfit and traditional jewellery" />
        <div>
            <p class="eyebrow">GET 30% OFF</p>
            <h2>Deal of the<br />week</h2><a class="button filled" href="{{ route('collections.index') }}">Shop now</a>
        </div>
    </section>

    <section class="customer-love wrap reveal" id="customer-love" aria-labelledby="customer-love-title">
        <div class="customer-love-heading">
            <p class="eyebrow">OUR TESTIMONIALS</p>
            <h2 id="customer-love-title">Customer Love</h2>
        </div>
        <div class="customer-love-grid">
            <article class="customer-love-card">
                <img src="{{ asset('images/customer-love-mansi.png') }}" alt="Mansi Dubey wearing a berry ethnic outfit" loading="lazy" decoding="async" />
                <div class="customer-love-copy">
                    <div class="customer-love-stars" aria-label="5 out of 5 stars">★★★★★</div>
                    <p>Mahalakshmi offers elegant ethnic wear, trendy co-ord sets, and premium indo-western styles crafted with perfect detailing. A trusted fashion brand for women who love classy and contemporary designs.</p>
                    <strong>MANSHI DUBEY</strong>
                    <span>AHMEDABAD</span>
                </div>
            </article>
            <article class="customer-love-card">
                <img src="{{ asset('images/customer-love-sarika.png') }}" alt="Sarika Singh wearing a pink embroidered kurta set" loading="lazy" decoding="async" />
                <div class="customer-love-copy">
                    <div class="customer-love-stars" aria-label="5 out of 5 stars">★★★★★</div>
                    <p>Mahalakshmi delivers high-quality gowns, kaftans, and modern festive wear with stunning craftsmanship. The perfect destination for premium women’s fashion online.</p>
                    <strong>SARIKA SINGH</strong>
                    <span>PATAN</span>
                </div>
            </article>
        </div>
    </section>
</main>
@endsection

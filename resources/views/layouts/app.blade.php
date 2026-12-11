<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Mahalakshmi | Contemporary Indian Wear')</title>
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
    @stack('styles')
</head>

<body>
    <div class="announcement"><span>MAHALAXMI • THE ART OF LIVING BEAUTIFULLY</span><span>•</span><span>Complimentary shipping across India</span><span>•</span><span>Made for every celebration</span></div>

    <header class="site-header">
        <a class="brand" href="{{ route('home') }}" aria-label="Mahalakshmi home">
            <img src="{{ asset('/images/logo_final.png') }}" alt="Mahalakshmi logo" class="logo-img">
        </a>
        <button class="menu-toggle" aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>
        <nav class="main-nav" aria-label="Main navigation">
            <a href="{{ route('home') }}" @class(['is-active' => request()->routeIs('home')]) @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a href="{{ route('collections.index') }}" data-nav-collections @class(['is-active' => request()->routeIs('collections.*', 'festive-favorites')]) @if (request()->routeIs('collections.*', 'festive-favorites')) aria-current="page" @endif>Collections</a>
            <a href="{{ route('categories.index') }}" data-nav-categories @class(['is-active' => request()->routeIs('categories.*', 'products.*', 'storefront.*')]) @if (request()->routeIs('categories.*', 'products.*', 'storefront.*')) aria-current="page" @endif>Categories</a>
            <a href="{{ route('pages.about-us') }}" @class(['is-active' => request()->routeIs('pages.about-us')]) @if (request()->routeIs('pages.about-us')) aria-current="page" @endif>About us</a>
            <a href="{{ route('pages.contact-us') }}" @class(['is-active' => request()->routeIs('pages.contact-us')]) @if (request()->routeIs('pages.contact-us')) aria-current="page" @endif>Contact us</a>
        </nav>
        <div class="nav-actions">
            <a @class(['wish', 'is-active' => request()->routeIs('wishlist.index')]) href="{{ route('wishlist.index') }}" aria-label="Wishlist" title="Wishlist" @if (request()->routeIs('wishlist.index')) aria-current="page" @endif>
                <i class="fa-regular fa-heart" aria-hidden="true"></i>
                <b data-wishlist-count aria-live="polite">0</b>
                <span>Wishlist</span>
            </a>
            @if ($navigationCategoryData->count() > 1)
                <div class="category-switcher-guide" data-category-switcher-guide>
                    <div class="category-switcher" data-category-switcher role="group" aria-label="Choose shopping category">
                        @foreach ($navigationCategoryData as $navigationCategoryOption)
                            <button
                                @class(['category-switcher-option', 'is-active' => $navigationCategoryOption['selected']])
                                type="button"
                                data-category-switch-option="{{ $navigationCategoryOption['key'] }}"
                                data-category-value="{{ $navigationCategoryOption['value'] }}"
                                data-category-selection-endpoint="{{ $navigationCategoryOption['selection_endpoint'] }}"
                                data-category-destination="{{ $navigationCategoryOption['categories_url'] }}"
                                aria-pressed="{{ $navigationCategoryOption['selected'] ? 'true' : 'false' }}"
                            >
                                <i class="fa-solid {{ $navigationCategoryOption['icon'] }}" aria-hidden="true"></i>
                                <span>{{ $navigationCategoryOption['name'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    <aside class="category-switcher-tip" data-category-switcher-tip role="status" hidden>
                        <button class="category-switcher-tip-close" type="button" data-category-switcher-tip-dismiss aria-label="Close category switcher tip">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                        <i class="fa-solid fa-wand-magic-sparkles category-switcher-tip-icon" aria-hidden="true"></i>
                        <strong>Switch anytime</strong>
                        <p>You can switch between categories here and explore their products anytime.</p>
                        <button class="category-switcher-tip-action" type="button" data-category-switcher-tip-dismiss>Got it</button>
                    </aside>
                </div>
            @endif
        </div>
    </header>

    @yield('content')

    <footer class="site-footer">
        <div class="footer-main">
            <div class="footer-brand">
                <a href="{{ route('home') }}" class="footer-logo-link">
                    <img src="{{ asset('/images/logo_final.png') }}" alt="Mahalakshmi Logo">
                </a>

                <p>
                    <b>Mahalakshmi Dresses, Decor &amp; Jewellery</b> is dedicated to bringing you elegant ethnic wear, beautiful home décor, and exquisite jewellery at affordable prices, helping every woman celebrate her unique style and make every occasion special.
                </p>
            </div>

            <div class="footer-column">
                <h4>Contact us</h4>

                <h5>⌖ &nbsp; Showroom address</h5>
                <p style="font-size: 18px !important;">5,6, Mahalaxmi Imitation Jewellary, Shiv Icon, Ambaji Rd, near Yash Township, Neliyu, Rajlaxmi Society, Patan, Gujarat 384265</p>

                <a href="tel:+919825572454">♧ &nbsp; +91 9825572454</a>
                <a href="tel:+919537706675">♧ &nbsp; +91 9537706675</a>
                <a href="mailto:info@mahalakshmi.com">✉ &nbsp; info@mahalakshmi.com</a>
            </div>

            <div class="footer-column">
                <h4>Information</h4>
                <a href="{{ route('pages.about-us') }}">About us</a>
                <a href="{{ route('pages.contact-us') }}">Contact us</a>
                <a href="{{ route('pages.faqs') }}">FAQ's</a>
                <a href="{{ route('pages.news') }}">News</a>
                <a href="{{ route('pages.privacy-policy') }}">Privacy policy</a>
                <a href="{{ route('pages.shipping-returns') }}">Shipping &amp; return</a>
                <a href="{{ route('pages.terms-conditions') }}">Terms &amp; condition</a>
                <a href="{{ route('pages.return-exchange') }}">Return &amp; exchange policy</a>
            </div>

            <div class="footer-column">
                <h4>Categories</h4>
                @forelse ($navigationCategories as $navigationCategory)
                    <a
                        href="{{ route('home') }}"
                        data-storefront-selection-link
                        data-category-value="{{ $navigationCategory->getRouteKey() }}"
                        data-category-selection-endpoint="{{ route('storefront.categories.selections.store') }}"
                    >{{ $navigationCategory->name }}</a>
                    @foreach ($navigationCategory->subcategories as $navigationSubcategory)
                        <a
                            href="{{ route('home') }}"
                            data-storefront-selection-link
                            data-category-value="{{ $navigationCategory->getRouteKey() }}"
                            data-subcategory-value="{{ $navigationSubcategory->getRouteKey() }}"
                            data-category-selection-endpoint="{{ route('storefront.categories.selections.store') }}"
                        >{{ $navigationSubcategory->name }}</a>
                    @endforeach
                @empty
                    <a href="{{ route('home') }}">Shop all categories</a>
                @endforelse
            </div>
        </div>

        <div class="footer-bottom">
            <p>© 2026, Powered by Mohilya Couture Pvt. Ltd</p>
        </div>
    </footer>

    <button class="back-top" aria-label="Back to top"><i class="fa-solid fa-arrow-up"></i></button>
    <script type="application/json" id="navigation-category-data">@json($navigationCategoryData)</script>
    <script src="{{ asset('assets/js/app.js') }}?v={{ filemtime(public_path('assets/js/app.js')) }}" defer></script>
    @stack('scripts')
</body>

</html>

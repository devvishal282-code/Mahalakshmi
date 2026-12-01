@extends('layouts.app')

@section('title', ($selectedSubcategory?->name ?? $selectedCategory->name).' Products | Mahalakshmi')

@section('content')
<main
    class="categories-page category-products-page"
    data-selected-category-key="{{ \Illuminate\Support\Str::slug($selectedCategory->name) }}"
>
    <nav class="category-products-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a>
        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        <a href="{{ route('categories.index', ['category' => \Illuminate\Support\Str::slug($selectedCategory->name)]) }}">{{ $selectedCategory->name }}</a>
        @if ($selectedSubcategory)
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">{{ $selectedSubcategory->name }}</span>
        @endif
    </nav>

    <header class="categories-page-heading">
        <p class="eyebrow collection-page-eyebrow">{{ $selectedSubcategory ? $selectedCategory->name : 'SELECTED CATEGORY' }}</p>
        <h1>{{ $selectedSubcategory?->name ?? $selectedCategory->name }}</h1>
        <p>Showing every available {{ $selectedSubcategory?->name ?? $selectedCategory->name }} product in one place.</p>
    </header>

    <div class="product-grid category-products-grid" aria-label="{{ $selectedSubcategory?->name ?? $selectedCategory->name }} products">
        @foreach ($products as $product)
            @include('partials.product-card', ['product' => $product])
        @endforeach
    </div>

    @if ($products->isEmpty())
        <div class="category-empty-state">
            <i class="fa-regular fa-gem" aria-hidden="true"></i>
            <h2>No products found</h2>
            <p>There are no available products in this selection right now.</p>
        </div>
    @endif
</main>
@endsection

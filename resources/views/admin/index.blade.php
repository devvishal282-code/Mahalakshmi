@extends('admin.adminLayout')

@section('title', 'Admin | Mahalakshmi')

@section('content')
    <section class="admin-dashboard" aria-labelledby="admin-dashboard-title">
        <div class="admin-dashboard-heading">
            <div>
                <p class="admin-dashboard-eyebrow">ADMIN WORKSPACE</p>
                <h1 id="admin-dashboard-title">Welcome, {{ auth()->user()->name }}</h1>
                <p class="admin-dashboard-description">Your live catalogue and recent store activity at a glance.</p>
            </div>
            <span class="admin-dashboard-status">
                <span aria-hidden="true"></span>
                Admin access active
            </span>
        </div>

        <div class="admin-dashboard-metrics" aria-label="Catalogue summary">
            <article class="admin-dashboard-metric">
                <span class="admin-dashboard-metric-icon is-green" aria-hidden="true"><i class="fa-solid fa-boxes-stacked"></i></span>
                <div>
                    <span>Total products</span>
                    <strong>{{ number_format($dashboardMetrics['total_products']) }}</strong>
                    <small>{{ number_format($dashboardMetrics['categories']) }} categories · {{ number_format($dashboardMetrics['subcategories']) }} subcategories</small>
                </div>
            </article>
            <article class="admin-dashboard-metric">
                <span class="admin-dashboard-metric-icon is-blue" aria-hidden="true"><i class="fa-solid fa-store"></i></span>
                <div>
                    <span>Live on storefront</span>
                    <strong>{{ number_format($dashboardMetrics['live_products']) }}</strong>
                    <small>{{ number_format($dashboardMetrics['hidden_products']) }} hidden or inactive</small>
                </div>
            </article>
            <article class="admin-dashboard-metric">
                <span class="admin-dashboard-metric-icon is-red" aria-hidden="true"><i class="fa-solid fa-bell"></i></span>
                <div>
                    <span>Unread notifications</span>
                    <strong>{{ number_format($dashboardMetrics['unread_notifications']) }}</strong>
                    <small>Recent store updates to review</small>
                </div>
            </article>
        </div>

        <div class="admin-dashboard-grid">
            <section class="admin-dashboard-panel admin-dashboard-panel--full" aria-labelledby="recent-products-title">
                <div class="admin-dashboard-panel-heading">
                    <div>
                        <p class="admin-dashboard-eyebrow">LATEST CATALOGUE</p>
                        <h2 id="recent-products-title">Recent products</h2>
                    </div>
                    <a href="{{ route('admin.products.index') }}">View all <span aria-hidden="true">→</span></a>
                </div>

                @if ($recentProducts->isEmpty())
                    <p class="admin-dashboard-panel-empty">No products have been added yet.</p>
                @else
                    <div class="admin-dashboard-product-list">
                        @foreach ($recentProducts as $product)
                            <article class="admin-dashboard-product-row">
                                <span class="admin-dashboard-product-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                                <div class="admin-dashboard-product-copy">
                                    <strong>{{ $product->name }}</strong>
                                    <small>{{ $product->category?->name ?? 'Uncategorized' }} · Added {{ $product->created_at->diffForHumans() }}</small>
                                </div>
                                <span @class([
                                    'admin-dashboard-badge',
                                    'is-live' => $product->status === 'active' && $product->show_marketplace,
                                    'is-hidden' => $product->status !== 'active' || ! $product->show_marketplace,
                                ])>
                                    {{ $product->status === 'active' && $product->show_marketplace ? 'Live' : 'Hidden' }}
                                </span>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="admin-dashboard-panel admin-dashboard-panel--wide" aria-labelledby="category-breakdown-title">
                <div class="admin-dashboard-panel-heading">
                    <div>
                        <p class="admin-dashboard-eyebrow">CATALOGUE MIX</p>
                        <h2 id="category-breakdown-title">Products by category</h2>
                    </div>
                    <a href="{{ route('admin.categories.index') }}">Manage categories <span aria-hidden="true">→</span></a>
                </div>

                @if ($categoryBreakdown->isEmpty())
                    <p class="admin-dashboard-panel-empty">No category data is available yet.</p>
                @else
                    <div class="admin-dashboard-category-list">
                        @foreach ($categoryBreakdown as $category)
                            @php($liveProductPercentage = $category->products_count > 0 ? min(100, round(($category->live_products_count / $category->products_count) * 100)) : 0)
                            <div class="admin-dashboard-category-row">
                                <div class="admin-dashboard-category-copy">
                                    <strong>{{ $category->name }}</strong>
                                    <small>{{ number_format($category->live_products_count) }} live of {{ number_format($category->products_count) }}</small>
                                </div>
                                <div
                                    class="admin-dashboard-category-track"
                                    role="progressbar"
                                    aria-label="{{ $category->name }} live products"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-valuenow="{{ $liveProductPercentage }}"
                                    aria-valuetext="{{ $liveProductPercentage }}% live ({{ number_format($category->live_products_count) }} of {{ number_format($category->products_count) }} products)"
                                >
                                    <span style="width: {{ $liveProductPercentage }}%"></span>
                                </div>
                                <strong>{{ number_format($category->products_count) }}</strong>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="admin-dashboard-panel" aria-labelledby="quick-actions-title">
                <div class="admin-dashboard-panel-heading">
                    <div>
                        <p class="admin-dashboard-eyebrow">SHORTCUTS</p>
                        <h2 id="quick-actions-title">Quick actions</h2>
                    </div>
                </div>
                <div class="admin-dashboard-actions">
                    <a href="{{ route('admin.products.create') }}"><i class="fa-solid fa-plus" aria-hidden="true"></i><span><strong>Add product</strong><small>Create a new marketplace item</small></span></a>
                    <a href="{{ route('admin.products.index') }}"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i><span><strong>Manage products</strong><small>Edit product details and visibility</small></span></a>
                    <a href="{{ route('admin.notifications.index') }}"><i class="fa-regular fa-bell" aria-hidden="true"></i><span><strong>Notifications</strong><small>{{ number_format($dashboardMetrics['unread_notifications']) }} unread store updates</small></span></a>
                    <a href="{{ route('home') }}"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i><span><strong>Preview storefront</strong><small>See the customer experience</small></span></a>
                </div>
            </section>
        </div>
    </section>
@endsection

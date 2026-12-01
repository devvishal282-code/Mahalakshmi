<?php

namespace App\Providers;

use App\Models\AdminNotification;
use App\Models\Category;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        view()->composer('layouts.app', function (View $view): void {
            $navigationCategories = Category::query()
                ->where('status', 'active')
                ->with(['subcategories' => function ($query): void {
                    $query->where('status', 'active')->orderBy('name');
                }])
                ->orderBy('name')
                ->get(['id', 'name']);

            $navigationCategoryData = $navigationCategories
                ->map(fn (Category $category): array => [
                    'key' => Str::slug($category->name),
                    'name' => $category->name,
                    'icon' => Str::contains(Str::lower($category->name), ['jewellery', 'jwellery', 'jewelry', 'jewel'])
                        ? 'fa-gem'
                        : 'fa-shirt',
                    'collection_url' => route('collections.index', [
                        'category' => Str::slug($category->name),
                    ]),
                    'categories_url' => route('categories.index', [
                        'category' => Str::slug($category->name),
                    ]),
                    'selection_endpoint' => route('storefront.categories.selections.store', $category),
                ])
                ->values();

            $view->with(compact('navigationCategories', 'navigationCategoryData'));
        });

        view()->composer('admin.adminLayout', function (View $view): void {
            $view->with([
                'unreadAdminNotificationCount' => AdminNotification::query()->whereNull('read_at')->count(),
                'recentAdminNotifications' => AdminNotification::query()
                    ->with('product:id,name')
                    ->latest('created_at')
                    ->latest('id')
                    ->limit(6)
                    ->get(),
            ]);
        });

        RateLimiter::for('admin-password-reset', function (Request $request): array {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(3)->by($email.'|'.$request->ip()),
                Limit::perHour(10)->by((string) $request->ip()),
            ];
        });

        RateLimiter::for('admin-otp-verification', function (Request $request): array {
            $resetId = (string) $request->session()->get('admin_password_reset.id', 'unknown');

            return [
                Limit::perMinute(10)->by($resetId.'|'.$request->ip()),
                Limit::perHour(30)->by((string) $request->ip()),
            ];
        });

        RateLimiter::for('admin-password-change', function (Request $request): Limit {
            return Limit::perMinute(5)->by(($request->user()?->getAuthIdentifier() ?? 'guest').'|'.$request->ip());
        });

        RateLimiter::for('whatsapp-enquiry', function (Request $request): Limit {
            $product = $request->route('product');
            $productId = is_object($product) ? $product->getKey() : (string) $product;

            return Limit::perMinute(10)->by($productId.'|'.$request->ip());
        });

        RateLimiter::for('category-selection', function (Request $request): Limit {
            $category = $request->route('category');
            $categoryId = is_object($category) ? $category->getKey() : (string) $category;

            return Limit::perMinute(10)->by($categoryId.'|'.$request->ip());
        });
    }
}

<?php

use App\Http\Controllers\AdminCollectionController;
use App\Http\Controllers\AdminLoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\ContentPageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StorefrontProductController;
use App\Http\Controllers\SubcategoryController;
use App\Http\Middleware\EnsureAdmin;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;

Route::get('/admin', [AdminLoginController::class, 'show'])->name('admin');
Route::post('/admin', [AdminLoginController::class, 'login'])->middleware('throttle:5,1')->name('admin.login');
Route::post('/admin/logout', [AdminLoginController::class, 'logout'])->middleware('auth')->name('admin.logout');
Route::get('/admin/forgot-password', [AdminLoginController::class, 'showForgot'])->name('admin.password.forgot');
Route::post('/admin/forgot-password', [AdminLoginController::class, 'sendOtp'])
    ->middleware('throttle:admin-password-reset')
    ->name('admin.password.email');
Route::get('/admin/verify-otp', [AdminLoginController::class, 'showOtp'])->name('admin.password.otp');
Route::post('/admin/verify-otp', [AdminLoginController::class, 'verifyOtp'])
    ->middleware('throttle:admin-otp-verification')
    ->name('admin.password.otp.verify');
Route::post('/admin/resend-otp', [AdminLoginController::class, 'resendOtp'])
    ->middleware('throttle:admin-password-reset')
    ->name('admin.password.otp.resend');
Route::get('/admin/reset-password', [AdminLoginController::class, 'showReset'])->name('admin.password.reset');
Route::post('/admin/reset-password', [AdminLoginController::class, 'resetPassword'])
    ->middleware('throttle:admin-password-reset')
    ->name('admin.password.reset.update');

Route::prefix('admin')->name('admin.')->middleware(['auth', EnsureAdmin::class])->group(function () {
    Route::get('/change-password', [AdminLoginController::class, 'edit'])->name('password.change');
    Route::put('/change-password', [AdminLoginController::class, 'update'])
        ->middleware('throttle:admin-password-change')
        ->name('password.change.update');

    Route::get('/collections', [AdminCollectionController::class, 'index'])->name('collections.index');
    Route::get('/collections/data', [AdminCollectionController::class, 'data'])->name('collections.data');
    Route::get('/collections/create', [AdminCollectionController::class, 'create'])->name('collections.create');
    Route::post('/collections', [AdminCollectionController::class, 'store'])->name('collections.store');
    Route::get('/collections/{collection}/edit', [AdminCollectionController::class, 'edit'])->name('collections.edit');
    Route::put('/collections/{collection}', [AdminCollectionController::class, 'update'])->name('collections.update');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/data', [CategoryController::class, 'data'])->name('categories.data');
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/subcategories', [SubcategoryController::class, 'index'])->name('subcategories.index');
    Route::get('/subcategories/data', [SubcategoryController::class, 'data'])->name('subcategories.data');
    Route::get('/subcategories/create', [SubcategoryController::class, 'create'])->name('subcategories.create');
    Route::post('/subcategories', [SubcategoryController::class, 'store'])->name('subcategories.store');
    Route::get('/subcategories/{subcategory}/edit', [SubcategoryController::class, 'edit'])->name('subcategories.edit');
    Route::put('/subcategories/{subcategory}', [SubcategoryController::class, 'update'])->name('subcategories.update');
    Route::delete('/subcategories/{subcategory}', [SubcategoryController::class, 'destroy'])->name('subcategories.destroy');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/data', [ProductController::class, 'data'])->name('products.data');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/delete', [ProductController::class, 'destroy'])->name('products.destroy');
});

Route::get('/', function () {
    $visibleProduct = function (Builder $query): void {
        $query
            ->where('products.status', 'active')
            ->where('products.show_marketplace', true)
            ->whereHas('category', function (Builder $categoryQuery): void {
                $categoryQuery->where('status', 'active');
            })
            ->where(function (Builder $subcategoryQuery): void {
                $subcategoryQuery
                    ->whereNull('products.subcategory_id')
                    ->orWhereHas('subcategory', function (Builder $query): void {
                        $query->where('status', 'active');
                    });
            });
    };

    $categories = Category::query()
        ->where('status', 'active')
        ->whereHas('products', $visibleProduct)
        ->with(['subcategories' => function ($query) use ($visibleProduct): void {
            $query
                ->where('status', 'active')
                ->whereHas('products', $visibleProduct)
                ->orderBy('name');
        }])
        ->orderBy('name')
        ->get();

    $products = Product::query()
        ->with(['category:id,name', 'subcategory:id,name', 'primaryImage'])
        ->where($visibleProduct)
        ->latest()
        ->get();

    return view('welcome', compact('categories', 'products'));
})->name('home');

Route::get('/products/{product}', [StorefrontProductController::class, 'show'])->name('products.show');

Route::view('/wishlist', 'wishlist.index')->name('wishlist.index');

Route::get('/festive-favorites', [CollectionController::class, 'festiveFavorites'])->name('festive-favorites');

Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
Route::get('/collections/festive-favorites', [CollectionController::class, 'festiveFavoritesCollection'])->name('collections.festive-favorites');
Route::get('/collections/coord-sets', [CollectionController::class, 'coordSets'])->name('collections.coord-sets');
Route::get('/collections/designer-kurtas', [CollectionController::class, 'designerKurtas'])->name('collections.designer-kurtas');
Route::get('/collections/wedding-edit', [CollectionController::class, 'weddingEdit'])->name('collections.wedding-edit');
Route::get('/collections/autumn-edit', [CollectionController::class, 'autumnEdit'])->name('collections.autumn-edit');
Route::get('/collections/everyday-elegance', [CollectionController::class, 'everydayElegance'])->name('collections.everyday-elegance');
Route::get('/collections/pastel-stories', [CollectionController::class, 'pastelStories'])->name('collections.pastel-stories');
Route::get('/collections/just-added', [CollectionController::class, 'justAdded'])->name('collections.just-added');
Route::get('/collections/ethnic-wear', [CollectionController::class, 'ethnicWear'])->name('collections.ethnic-wear');
Route::get('/collections/cord-set', [CollectionController::class, 'cordSet'])->name('collections.cord-set');
Route::get('/collections/gown', [CollectionController::class, 'gown'])->name('collections.gown');
Route::get('/collections/indo-western', [CollectionController::class, 'indoWestern'])->name('collections.indo-western');
Route::get('/collections/fusion-wear', [CollectionController::class, 'fusionWear'])->name('collections.fusion-wear');

Route::get('/pages/about-us', [ContentPageController::class, 'aboutUs'])->name('pages.about-us');
Route::get('/pages/contact-us', [ContentPageController::class, 'contactUs'])->name('pages.contact-us');
Route::get('/pages/faqs', [ContentPageController::class, 'faqs'])->name('pages.faqs');
Route::get('/pages/news', [ContentPageController::class, 'news'])->name('pages.news');
Route::get('/pages/privacy-policy', [ContentPageController::class, 'privacyPolicy'])->name('pages.privacy-policy');
Route::get('/pages/shipping-returns', [ContentPageController::class, 'shippingReturns'])->name('pages.shipping-returns');
Route::get('/pages/terms-conditions', [ContentPageController::class, 'termsConditions'])->name('pages.terms-conditions');
Route::get('/pages/return-exchange', [ContentPageController::class, 'returnExchange'])->name('pages.return-exchange');

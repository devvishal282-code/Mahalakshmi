<?php

use App\Models\AdminNotification;
use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

it('records a WhatsApp enquiry for a marketplace product', function () {
    $product = Product::query()->create([
        'name' => 'Emerald Necklace',
        'price' => 1999,
        'show_marketplace' => true,
    ]);

    $this->postJson(route('products.whatsapp-enquiries.store', $product))
        ->assertCreated()
        ->assertJsonPath('message', 'Enquiry recorded.');

    $this->assertDatabaseHas('admin_notifications', [
        'product_id' => $product->id,
        'type' => 'whatsapp_enquiry',
        'title' => 'New WhatsApp enquiry',
        'message' => 'A customer opened WhatsApp enquiry for Emerald Necklace.',
        'read_at' => null,
    ]);
});

it('renders the notifications page when there are no notifications', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.notifications.index'))
        ->assertOk()
        ->assertSee('No notifications yet')
        ->assertDontSee('Mark all as read');
});

it('groups notifications by date and provides a paginated load more response', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    foreach (range(1, 6) as $notificationNumber) {
        $notification = AdminNotification::factory()->create([
            'title' => "Today notification {$notificationNumber}",
        ]);
        $notification->forceFill(['created_at' => now()->subMinutes($notificationNumber)])->save();
    }

    foreach (range(1, 6) as $notificationNumber) {
        $notification = AdminNotification::factory()->create([
            'title' => "Yesterday notification {$notificationNumber}",
        ]);
        $notification->forceFill(['created_at' => now()->subDay()->subMinutes($notificationNumber)])->save();
    }

    $olderNotification = AdminNotification::factory()->create(['title' => 'Older notification']);
    $olderNotification->forceFill(['created_at' => now()->subDays(2)])->save();

    $this->actingAs($admin)
        ->get(route('admin.notifications.index'))
        ->assertOk()
        ->assertSee('Today')
        ->assertSee('Yesterday')
        ->assertSee('data-notification-load-more', false)
        ->assertSee('data-read-url', false)
        ->assertDontSee('Mark all as read')
        ->assertDontSee('Older notification');

    $this->actingAs($admin)
        ->getJson(route('admin.notifications.index', ['page' => 2]))
        ->assertOk()
        ->assertJsonPath('next_page_url', null)
        ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'Older notification'));
});

it('returns 404 when a WhatsApp enquiry is submitted for a hidden product', function () {
    $product = Product::query()->create([
        'name' => 'Private Necklace',
        'price' => 1999,
        'show_marketplace' => false,
    ]);

    $this->postJson(route('products.whatsapp-enquiries.store', $product))
        ->assertNotFound();

    $this->assertDatabaseCount('admin_notifications', 0);
});

it('returns 404 when a WhatsApp enquiry is submitted for a product in an inactive category', function () {
    $category = Category::query()->create([
        'name' => 'Archived Jewellery',
        'status' => 'draft',
    ]);
    $product = Product::query()->create([
        'category_id' => $category->id,
        'name' => 'Archived Necklace',
        'price' => 1999,
        'show_marketplace' => true,
    ]);

    $this->postJson(route('products.whatsapp-enquiries.store', $product))
        ->assertNotFound();

    $this->assertDatabaseCount('admin_notifications', 0);
});

it('records the category selected from the choose-category popup', function () {
    $category = Category::query()->create([
        'name' => 'Dresses',
        'status' => 'active',
    ]);

    $this->postJson(route('storefront.categories.selections.store'), [
        'category' => $category->getRouteKey(),
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Category selection recorded.')
        ->assertSessionHas('storefront.selected_category_id', $category->id);

    $this->assertDatabaseHas('admin_notifications', [
        'type' => 'category_selection',
        'title' => 'Category selected',
        'message' => 'A customer selected Dresses from the choose-category popup.',
        'read_at' => null,
    ]);
});

it('stores a selected subcategory from the request body without putting it in the route', function () {
    $category = Category::query()->create([
        'name' => 'Dresses',
        'status' => 'active',
    ]);
    $subcategory = Subcategory::query()->create([
        'category_id' => $category->id,
        'name' => 'Gowns',
        'status' => 'active',
    ]);

    $this->postJson(route('storefront.categories.selections.store'), [
        'category' => $category->getRouteKey(),
        'subcategory' => $subcategory->getRouteKey(),
    ])
        ->assertCreated()
        ->assertJsonPath('category', 'Dresses')
        ->assertJsonPath('subcategory', 'Gowns')
        ->assertSessionHas('storefront.selected_category_id', $category->id)
        ->assertSessionHas('storefront.selected_subcategory_id', $subcategory->id);
});

it('returns 404 when the selected subcategory belongs to another category', function () {
    $category = Category::query()->create(['name' => 'Dresses', 'status' => 'active']);
    $otherCategory = Category::query()->create(['name' => 'Jewellery', 'status' => 'active']);
    $subcategory = Subcategory::query()->create([
        'category_id' => $otherCategory->id,
        'name' => 'Necklaces',
        'status' => 'active',
    ]);

    $this->postJson(route('storefront.categories.selections.store'), [
        'category' => $category->getRouteKey(),
        'subcategory' => $subcategory->getRouteKey(),
    ])->assertNotFound();

    $this->assertDatabaseCount('admin_notifications', 0);
});

it('marks notifications as read for an authenticated admin', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $notification = AdminNotification::query()->create([
        'type' => 'whatsapp_enquiry',
        'title' => 'New WhatsApp enquiry',
        'message' => 'A customer opened WhatsApp enquiry for Emerald Necklace.',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.notifications.show', $notification))
        ->assertRedirectToRoute('admin.notifications.index');

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('marks every unread notification as read when the dropdown requests it', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $unreadNotification = AdminNotification::query()->create([
        'type' => 'whatsapp_enquiry',
        'title' => 'New WhatsApp enquiry',
        'message' => 'A customer opened WhatsApp enquiry for Emerald Necklace.',
    ]);
    $readNotification = AdminNotification::query()->create([
        'type' => 'category_selection',
        'title' => 'Category selected',
        'message' => 'A customer selected Dresses from the choose-category popup.',
        'read_at' => now(),
    ]);

    $this->actingAs($admin)
        ->postJson(route('admin.notifications.read-all'))
        ->assertOk()
        ->assertJsonPath('message', 'Notifications marked as read.');

    expect($unreadNotification->fresh()->read_at)->not->toBeNull();
    expect($readNotification->fresh()->read_at)->not->toBeNull();
});

uses(LazilyRefreshDatabase::class);

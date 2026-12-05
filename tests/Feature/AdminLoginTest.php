<?php

use App\Models\AdminNotification;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows an admin to log in and returns them to the admin route', function () {
    $admin = User::factory()->create([
        'password' => 'correct-password',
    ]);
    $admin->forceFill(['is_admin' => true])->save();

    $this->post(route('admin.login'), [
        'email' => $admin->email,
        'password' => 'correct-password',
    ])
        ->assertRedirect(route('admin'));

    $this->assertAuthenticatedAs($admin);

    $this->get(route('admin'))
        ->assertOk()
        ->assertSee('Welcome, '.$admin->name)
        ->assertSee('Dashboard')
        ->assertSee('Market Place')
        ->assertSee('Logout')
        ->assertSee('Total products')
        ->assertSee('Live on storefront')
        ->assertSee('Recent products')
        ->assertSee('Products by category')
        ->assertSee('Quick actions')
        ->assertDontSee('Stock attention')
        ->assertSeeInOrder([
            'aria-label="Open notifications"',
            'aria-label="Open profile menu"',
        ], false);
});

it('rejects a valid user who is not an admin', function () {
    $user = User::factory()->create([
        'password' => 'correct-password',
    ]);

    $this->from(route('admin'))
        ->post(route('admin.login'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ])
        ->assertRedirect(route('admin'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('shows live catalogue metrics and category progress on the admin dashboard', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $category = Category::create(['name' => 'Dresses', 'status' => 'active']);

    Product::create([
        'category_id' => $category->id,
        'name' => 'Live Gown',
        'price' => 1499,
        'stock_quantity' => 3,
        'status' => 'active',
        'show_marketplace' => true,
    ]);

    Product::create([
        'category_id' => $category->id,
        'name' => 'Hidden Kurta',
        'price' => 999,
        'stock_quantity' => 0,
        'status' => 'draft',
        'show_marketplace' => false,
    ]);

    AdminNotification::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin'))
        ->assertOk()
        ->assertViewHas('dashboardMetrics', fn (array $metrics): bool => $metrics === [
            'total_products' => 2,
            'live_products' => 1,
            'hidden_products' => 1,
            'categories' => 1,
            'subcategories' => 0,
            'unread_notifications' => 1,
        ])
        ->assertSee('Live Gown')
        ->assertSee('Hidden Kurta')
        ->assertSee('aria-valuenow="50"', false)
        ->assertSee('50% live (1 of 2 products)')
        ->assertDontSee('stock');
});

it('rejects invalid admin credentials', function () {
    $admin = User::factory()->create([
        'password' => 'correct-password',
    ]);
    $admin->forceFill(['is_admin' => true])->save();

    $this->from(route('admin'))
        ->post(route('admin.login'), [
            'email' => $admin->email,
            'password' => 'incorrect-password',
        ])
        ->assertRedirect(route('admin'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logs out a non-admin who visits the admin route while authenticated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin'))
        ->assertOk()
        ->assertSee('Admin Login');

    $this->assertGuest();
});

it('logs out an admin and returns to the login page', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    $this->actingAs($admin)
        ->post(route('admin.logout'))
        ->assertRedirect(route('admin'));

    $this->assertGuest();

    $this->get(route('admin'))
        ->assertOk()
        ->assertSee('Admin Login');
});

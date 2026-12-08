<?php

use App\Models\User;

it('redirects guests from Telescope to the admin login', function () {
    $this->get(route('telescope'))
        ->assertRedirect(route('admin'));
});

it('forbids authenticated non-admin users from Telescope', function () {
    $user = User::factory()->make();

    $this->actingAs($user)
        ->get(route('telescope'))
        ->assertForbidden();
});

it('allows authenticated admins to open Telescope', function () {
    $admin = User::factory()->make(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('telescope'))
        ->assertOk()
        ->assertSee('Telescope');
});

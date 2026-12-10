<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the separate staff login form with a CSRF token', function () {
    $this->get(route('admin.login'))
        ->assertOk()
        ->assertSee('HOTEL STAFF')
        ->assertSee('Admin sign in.')
        ->assertSee('Email Address')
        ->assertSee('autocomplete="email"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('name="_token"', false);
});

it('lets an admin sign in with valid credentials and redirects to the dashboard', function () {
    $admin = Admin::factory()->create([
        'email' => 'manager@example.test',
        'password' => 'correct-password',
    ]);

    $this->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'correct-password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin, 'admin');
});

it('rejects an incorrect password with a generic message', function () {
    $admin = Admin::factory()->create([
        'email' => 'manager@example.test',
        'password' => 'correct-password',
    ]);

    $this->from(route('admin.login'))->post(route('admin.login.store'), [
        'email' => $admin->email,
        'password' => 'wrong-password',
    ])->assertRedirect(route('admin.login'))
        ->assertSessionHasErrors(['credentials' => 'Email or password is incorrect.']);

    $this->assertGuest('admin');
});

it('does not allow a guest account to sign in to the admin guard', function () {
    $guest = User::factory()->create([
        'email' => 'guest@example.test',
        'password' => 'guest-password',
    ]);

    $this->post(route('admin.login.store'), [
        'email' => $guest->email,
        'password' => 'guest-password',
    ])->assertRedirect(route('admin.login'));

    $this->assertGuest('admin');
});

it('redirects unauthenticated visitors from the admin dashboard to admin sign in', function () {
    $this->get('/admin')->assertRedirect(route('admin.login'));
    $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
});

it('signs an admin out and invalidates the admin session', function () {
    $admin = Admin::factory()->create();
    $this->actingAs($admin, 'admin');

    $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

    $this->assertGuest('admin');
});

it('limits admin sign in to five attempts per email and IP', function () {
    $firstAdmin = Admin::factory()->create([
        'email' => 'first-manager@example.test',
        'password' => 'correct-password',
    ]);
    $secondAdmin = Admin::factory()->create([
        'email' => 'second-manager@example.test',
        'password' => 'correct-password',
    ]);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('admin.login.store'), [
            'email' => $firstAdmin->email,
            'password' => 'wrong-password',
        ])->assertRedirect(route('admin.login'));
    }

    $this->post(route('admin.login.store'), [
        'email' => $secondAdmin->email,
        'password' => 'correct-password',
    ])->assertRedirect(route('admin.dashboard'));

    auth('admin')->logout();

    $this->post(route('admin.login.store'), [
        'email' => $firstAdmin->email,
        'password' => 'wrong-password',
    ])->assertStatus(429)
        ->assertSee('Too many attempts. Please try again in');
});

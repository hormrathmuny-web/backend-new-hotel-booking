<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('sends both staff roles to the shared management login page', function () {
    $this->get(route('admin.login'))
        ->assertRedirect(config('services.frontend.url').'/management/login');
    $this->get(route('property-owner.login'))
        ->assertRedirect(config('services.frontend.url').'/management/login');
});

it('lets an admin sign in through the shared endpoint and identifies the database role', function () {
    $admin = Admin::factory()->create([
        'email' => 'manager@example.test',
        'password' => 'correct-password',
    ]);

    $response = $this->postJson(route('staff-auth.login'), [
        'identifier' => $admin->email,
        'password' => 'correct-password',
        'remember' => true,
    ])->assertOk()->assertJsonPath('data.user.role', 'admin');

    expect($response->json('data.token'))->toBeString()->not->toBeEmpty();
    $this->assertAuthenticatedAs($admin, 'admin');
    $this->get(route('admin.dashboard'))->assertOk();
});

it('rejects an incorrect password with a generic message', function () {
    $admin = Admin::factory()->create([
        'email' => 'manager@example.test',
        'password' => 'correct-password',
    ]);

    $this->postJson(route('staff-auth.login'), [
        'identifier' => $admin->email,
        'password' => 'wrong-password',
    ])->assertUnauthorized()->assertJsonPath('message', 'Email or password is incorrect.');

    $this->assertGuest('admin');
});

it('rejects an unknown email with the same generic credential message', function () {
    $this->postJson(route('staff-auth.login'), [
        'identifier' => 'unknown@example.test',
        'password' => 'any-password',
    ])->assertUnauthorized()->assertJsonPath('message', 'Email or password is incorrect.');
});

it('does not allow a guest account to sign in to the admin guard', function () {
    $guest = User::factory()->create([
        'email' => 'guest@example.test',
        'password' => 'guest-password',
    ]);

    $this->postJson(route('staff-auth.login'), [
        'identifier' => $guest->email,
        'password' => 'guest-password',
    ])->assertForbidden()->assertJsonPath('message', 'This login page is for hotel management staff only.');

    $this->assertGuest('admin');
});

it('redirects unauthenticated visitors from the admin dashboard to admin sign in', function () {
    $this->get('/admin')->assertRedirect(config('services.frontend.url').'/management/login');
    $this->get('/admin/dashboard')->assertRedirect(config('services.frontend.url').'/management/login');
});

it('signs an admin out and invalidates the admin session', function () {
    $admin = Admin::factory()->create();
    $this->actingAs($admin, 'admin');

    $this->postJson(route('staff-auth.logout'))->assertOk();

    $this->assertGuest('admin');
    $this->get(route('admin.dashboard'))
        ->assertRedirect(config('services.frontend.url').'/management/login');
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
        $this->postJson(route('staff-auth.login'), [
            'identifier' => $firstAdmin->email,
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    $this->postJson(route('staff-auth.login'), [
        'identifier' => $secondAdmin->email,
        'password' => 'correct-password',
    ])->assertOk();

    auth('admin')->logout();

    $this->postJson(route('staff-auth.login'), [
        'identifier' => $firstAdmin->email,
        'password' => 'wrong-password',
    ])->assertTooManyRequests()
        ->assertJsonPath('message', 'Too many attempts. Please try again in 60 seconds.');
});

it('rejects an inactive management account after checking its password', function () {
    $admin = Admin::factory()->create([
        'email' => 'inactive@example.test',
        'password' => 'correct-password',
        'is_active' => false,
    ]);

    $this->postJson(route('staff-auth.login'), [
        'identifier' => $admin->email,
        'password' => 'correct-password',
    ])->assertForbidden()->assertJsonPath('message', 'This account is inactive. Contact an administrator.');

    $this->assertGuest('admin');
});

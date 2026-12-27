<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records account events, lists customers, and revokes access when deactivated', function () {
    $registration = $this->postJson('/api/auth/register', [
        'name' => 'Jamie Guest',
        'email' => 'jamie@example.com',
        'phone' => '+85512345678',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'terms_accepted' => true,
    ])->assertCreated();

    $customer = User::query()->where('email', 'jamie@example.com')->firstOrFail();
    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $customer->id,
        'activity_type' => 'customer.registered',
        'subject_id' => $customer->id,
    ]);

    $admin = Admin::factory()->create();
    $adminToken = $this->postJson('/api/admin/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->json('data.token');
    $adminHeaders = ['Authorization' => 'Bearer '.$adminToken];

    $this->getJson('/api/admin/customers', $adminHeaders)
        ->assertOk()
        ->assertJsonPath('data.data.0.email', 'jamie@example.com')
        ->assertJsonMissingPath('data.data.0.password');

    $this->getJson('/api/admin/activity-logs', $adminHeaders)
        ->assertOk()
        ->assertJsonFragment(['activity_type' => 'customer.registered']);

    $this->patchJson('/api/admin/customers/'.$customer->id, ['isActive' => false], $adminHeaders)
        ->assertOk()
        ->assertJsonPath('data.isActive', false);

    $this->assertDatabaseHas('activity_logs', [
        'admin_id' => $admin->id,
        'activity_type' => 'customer.deactivated',
        'subject_id' => $customer->id,
    ]);

    $this->getJson('/api/auth/me', ['Authorization' => 'Bearer '.$registration->json('data.token')])
        ->assertUnauthorized();
});

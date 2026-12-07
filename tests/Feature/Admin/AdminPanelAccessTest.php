<?php

use App\Models\User;

test('guests are redirected to the admin login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('customers cannot open the admin panel', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

test('admins can open the admin panel', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertOk()
        ->assertSee('Vio');
});

test('the admin flag cannot be mass assigned', function () {
    $user = User::factory()->create();

    $user->fill(['is_admin' => true])->save();

    expect($user->fresh()->is_admin)->toBeFalse();
});

test('vio:admin promotes an existing user', function () {
    $user = User::factory()->create(['email' => 'manager@vio.test']);

    $this->artisan('vio:admin', ['email' => 'Manager@Vio.test'])->assertSuccessful();

    expect($user->fresh()->is_admin)->toBeTrue();
});

test('vio:admin creates a verified admin when the user does not exist', function () {
    $this->artisan('vio:admin', ['email' => 'owner@vio.test'])
        ->expectsQuestion('Name', 'Owner')
        ->expectsQuestion('Password', 'a-very-long-password')
        ->assertSuccessful();

    $user = User::query()->where('email', 'owner@vio.test')->firstOrFail();

    expect($user->is_admin)->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->canAccessPanel(filament()->getPanel('admin')))->toBeTrue();
});

test('vio:admin rejects an invalid email', function () {
    $this->artisan('vio:admin', ['email' => 'not-an-email'])->assertFailed();
});

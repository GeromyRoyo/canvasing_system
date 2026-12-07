<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the login page', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Sign in')
        ->assertDontSee('Register')
        ->assertDontSee('head@canvass.test');
});

it('does not expose public registration', function () {
    $this->get('/register')->assertNotFound();
});

it('signs in an active member and redirects to the dashboard', function () {
    $member = User::factory()->create([
        'role' => UserRole::Member,
        'is_active' => true,
        'password' => 'password',
    ]);

    $this->post('/login', [
        'email' => $member->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($member);
});

it('blocks deactivated accounts from signing in', function () {
    $member = User::factory()->create([
        'role' => UserRole::Member,
        'is_active' => false,
        'password' => 'password',
    ]);

    $this->from('/login')->post('/login', [
        'email' => $member->email,
        'password' => 'password',
    ])->assertRedirect('/login');

    $this->assertGuest();
});

it('rejects an invalid password', function () {
    $member = User::factory()->create([
        'role' => UserRole::Member,
        'is_active' => true,
        'password' => 'password',
    ]);

    $this->from('/login')->post('/login', [
        'email' => $member->email,
        'password' => 'wrong-password',
    ])->assertRedirect('/login');

    $this->assertGuest();
});

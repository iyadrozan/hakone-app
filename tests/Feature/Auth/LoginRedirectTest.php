<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('authenticated owner is redirected away from login to owner dashboard', function () {
    $owner = User::query()->create([
        'name' => 'Owner Test',
        'email' => 'owner-login-test@hakone.test',
        'password' => Hash::make('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $response = $this->actingAs($owner)->get('/login');

    $response->assertRedirect(route('owner.dashboard'));
});

test('authenticated renter is redirected away from login to renter dashboard', function () {
    $renter = User::query()->create([
        'name' => 'Renter Test',
        'email' => 'renter-login-test@hakone.test',
        'password' => Hash::make('password'),
        'role' => User::ROLE_RENTER,
    ]);

    $response = $this->actingAs($renter)->get('/login');

    $response->assertRedirect(route('renter.dashboard'));
});

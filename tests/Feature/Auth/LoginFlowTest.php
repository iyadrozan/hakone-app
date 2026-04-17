<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
});

test('owner can log in and access owner dashboard', function () {
    $owner = User::query()->create([
        'name' => 'Owner Flow Test',
        'email' => 'owner-flow-test@hakone.test',
        'password' => Hash::make('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $this->post('/login', [
        'email' => $owner->email,
        'password' => 'password',
    ])->assertRedirect(route('owner.dashboard'));

    $this->assertAuthenticatedAs($owner);
    $this->get(route('owner.dashboard'))->assertOk();
});

test('renter can log in and access renter dashboard', function () {
    $renter = User::query()->create([
        'name' => 'Renter Flow Test',
        'email' => 'renter-flow-test@hakone.test',
        'password' => Hash::make('password'),
        'role' => User::ROLE_RENTER,
    ]);

    $this->post('/login', [
        'email' => $renter->email,
        'password' => 'password',
    ])->assertRedirect(route('renter.dashboard'));

    $this->assertAuthenticatedAs($renter);
    $this->get(route('renter.dashboard'))->assertOk();
});

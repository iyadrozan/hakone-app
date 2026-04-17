<?php

use App\Models\OwnerRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
});

test('owner request signup creates pending request and does not authenticate user', function () {
    $response = $this->post('/register', [
        'intent' => 'owner_request',
        'name' => 'Calon Owner',
        'email' => 'calon-owner@hakone.test',
        'phone' => '081234567890',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response
        ->assertRedirect(route('login'))
        ->assertSessionHas('success');

    $user = User::query()->where('email', 'calon-owner@hakone.test')->first();

    expect($user)->not->toBeNull();
    expect($user?->role)->toBe(User::ROLE_RENTER);
    expect(OwnerRequest::query()->where('user_id', $user?->id)->value('status'))->toBe(OwnerRequest::STATUS_PENDING);
    $this->assertGuest();
});

test('pending owner request user is redirected to owner request status after login', function () {
    $user = User::query()->create([
        'name' => 'Pending Owner',
        'email' => 'pending-owner@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_RENTER,
    ]);

    OwnerRequest::query()->create([
        'user_id' => $user->id,
        'status' => OwnerRequest::STATUS_PENDING,
        'submitted_at' => now(),
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ])->assertRedirect(route('owner-request.status'));

    $this->assertAuthenticatedAs($user);

    $this->get(route('owner-request.status'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/owner-request-status')
            ->where('requestStatus.status', OwnerRequest::STATUS_PENDING)
        );
});

test('approved owner request user can log in as owner', function () {
    $user = User::query()->create([
        'name' => 'Approved Owner',
        'email' => 'approved-owner@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_OWNER,
    ]);

    OwnerRequest::query()->create([
        'user_id' => $user->id,
        'status' => OwnerRequest::STATUS_APPROVED,
        'submitted_at' => now(),
        'approved_at' => now(),
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ])->assertRedirect(route('owner.dashboard'));
});

test('rejected owner request sets seen timestamp when opening status page', function () {
    $user = User::query()->create([
        'name' => 'Rejected Owner',
        'email' => 'rejected-owner@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_RENTER,
    ]);

    $ownerRequest = OwnerRequest::query()->create([
        'user_id' => $user->id,
        'status' => OwnerRequest::STATUS_REJECTED,
        'submitted_at' => now()->subDays(2),
        'rejected_at' => now()->subDay(),
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ])->assertRedirect(route('owner-request.status'));

    $this->get(route('owner-request.status'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/owner-request-status')
            ->where('requestStatus.status', OwnerRequest::STATUS_REJECTED)
        );

    expect($ownerRequest->fresh()->rejection_seen_at)->not->toBeNull();
});

test('expired rejected owner account is archived and email becomes reusable', function () {
    $user = User::query()->create([
        'name' => 'Expired Rejected Owner',
        'email' => 'expired-rejected-owner@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_RENTER,
    ]);

    OwnerRequest::query()->create([
        'user_id' => $user->id,
        'status' => OwnerRequest::STATUS_REJECTED,
        'submitted_at' => now()->subDays(4),
        'rejected_at' => now()->subDays(2),
        'rejection_seen_at' => now()->subDays(2),
    ]);

    $this->post('/register', [
        'intent' => 'renter',
        'name' => 'Reuse Email',
        'email' => 'expired-rejected-owner@hakone.test',
        'phone' => '081399999999',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('renter.dashboard'));

    expect(User::query()->where('email', 'expired-rejected-owner@hakone.test')->count())->toBe(1);
    expect(User::withTrashed()->find($user->id)?->trashed())->toBeTrue();
});

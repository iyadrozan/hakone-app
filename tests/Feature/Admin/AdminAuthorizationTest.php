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

test('admin can access owner request management and approve request', function () {
    $admin = User::query()->create([
        'name' => 'Hakone Admin',
        'email' => 'admin-authorization@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_ADMIN,
    ]);

    $candidate = User::query()->create([
        'name' => 'Candidate Owner',
        'email' => 'candidate-owner@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_RENTER,
    ]);

    $ownerRequest = OwnerRequest::query()->create([
        'user_id' => $candidate->id,
        'status' => OwnerRequest::STATUS_PENDING,
        'submitted_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.owner-requests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/owner-requests/index')
            ->has('ownerRequests', 1)
            ->where('ownerRequests.0.user.email', 'candidate-owner@hakone.test')
        );

    $this->actingAs($admin)
        ->post(route('admin.owner-requests.approve', $ownerRequest))
        ->assertRedirect();

    expect($candidate->fresh()->role)->toBe(User::ROLE_OWNER);
    expect($ownerRequest->fresh()->status)->toBe(OwnerRequest::STATUS_APPROVED);
});

test('owner cannot access admin routes', function () {
    $owner = User::query()->create([
        'name' => 'Regular Owner',
        'email' => 'regular-owner@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_OWNER,
    ]);

    $this->actingAs($owner)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('owner.dashboard'));
});

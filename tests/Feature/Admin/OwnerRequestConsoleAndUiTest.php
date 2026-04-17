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

test('cleanup command archives rejected owner requests that already passed the grace period', function () {
    $expiredUser = User::query()->create([
        'name' => 'Expired Candidate',
        'email' => 'expired-candidate@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_RENTER,
    ]);

    OwnerRequest::query()->create([
        'user_id' => $expiredUser->id,
        'status' => OwnerRequest::STATUS_REJECTED,
        'submitted_at' => now()->subDays(5),
        'rejected_at' => now()->subDays(2),
        'rejection_seen_at' => now()->subDays(2),
    ]);

    $freshRejectedUser = User::query()->create([
        'name' => 'Fresh Candidate',
        'email' => 'fresh-candidate@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_RENTER,
    ]);

    OwnerRequest::query()->create([
        'user_id' => $freshRejectedUser->id,
        'status' => OwnerRequest::STATUS_REJECTED,
        'submitted_at' => now()->subDays(2),
        'rejected_at' => now()->subHours(3),
        'rejection_seen_at' => now()->subHours(3),
    ]);

    $this->artisan('app:cleanup-expired-rejected-owner-requests')
        ->expectsOutput('1 akun calon owner expired dibersihkan.')
        ->assertSuccessful();

    expect(User::withTrashed()->find($expiredUser->id)?->trashed())->toBeTrue();
    expect(User::withTrashed()->find($freshRejectedUser->id)?->trashed())->toBeFalse();
});

test('admin owner request page exposes summary and search filters', function () {
    $admin = User::query()->create([
        'name' => 'Hakone Admin',
        'email' => 'admin-owner-request-ui@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_ADMIN,
    ]);

    $pendingCandidate = User::query()->create([
        'name' => 'Calon Pending',
        'email' => 'pending-owner-ui@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_RENTER,
        'phone' => '081111111111',
    ]);

    OwnerRequest::query()->create([
        'user_id' => $pendingCandidate->id,
        'status' => OwnerRequest::STATUS_PENDING,
        'submitted_at' => now(),
    ]);

    $rejectedCandidate = User::query()->create([
        'name' => 'Calon Ditolak',
        'email' => 'rejected-owner-ui@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_RENTER,
        'phone' => '082222222222',
    ]);

    OwnerRequest::query()->create([
        'user_id' => $rejectedCandidate->id,
        'status' => OwnerRequest::STATUS_REJECTED,
        'submitted_at' => now()->subDay(),
        'rejected_at' => now(),
        'rejection_reason' => 'Dokumen tidak lengkap',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.owner-requests.index', ['status' => 'pending', 'search' => 'Pending']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/owner-requests/index')
            ->where('filters.status', 'pending')
            ->where('filters.search', 'Pending')
            ->where('summary.pending', 1)
            ->where('summary.rejected', 1)
            ->has('ownerRequests', 1)
            ->where('ownerRequests.0.user.email', 'pending-owner-ui@hakone.test')
        );
});

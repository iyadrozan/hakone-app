<?php

namespace App\Services;

use App\Models\OwnerRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OwnerRequestService
{
    public function createForUser(User $user): OwnerRequest
    {
        return DB::transaction(function () use ($user): OwnerRequest {
            return OwnerRequest::query()->create([
                'user_id' => $user->id,
                'status' => OwnerRequest::STATUS_PENDING,
                'submitted_at' => now(),
            ]);
        });
    }

    public function markContacted(OwnerRequest $ownerRequest, User $admin, ?string $notes = null): OwnerRequest
    {
        $ownerRequest->forceFill([
            'status' => OwnerRequest::STATUS_CONTACTED,
            'contacted_at' => now(),
            'contacted_by' => $admin->id,
            'notes' => $notes ?: $ownerRequest->notes,
        ])->save();

        return $ownerRequest->refresh();
    }

    public function approve(OwnerRequest $ownerRequest, User $admin): OwnerRequest
    {
        return DB::transaction(function () use ($ownerRequest, $admin): OwnerRequest {
            $ownerRequest->user->forceFill([
                'role' => User::ROLE_OWNER,
            ])->save();

            $ownerRequest->forceFill([
                'status' => OwnerRequest::STATUS_APPROVED,
                'approved_at' => now(),
                'approved_by' => $admin->id,
            ])->save();

            return $ownerRequest->refresh();
        });
    }

    public function reject(OwnerRequest $ownerRequest, User $admin, ?string $reason = null): OwnerRequest
    {
        $ownerRequest->forceFill([
            'status' => OwnerRequest::STATUS_REJECTED,
            'rejected_at' => now(),
            'rejected_by' => $admin->id,
            'rejection_reason' => $reason,
        ])->save();

        return $ownerRequest->refresh();
    }

    public function markRejectedAsSeen(OwnerRequest $ownerRequest): OwnerRequest
    {
        if ($ownerRequest->rejection_seen_at === null) {
            $ownerRequest->forceFill([
                'rejection_seen_at' => now(),
            ])->save();
        }

        return $ownerRequest->refresh();
    }

    public function expireRejectedAccountIfNeededByEmail(?string $email): void
    {
        if (! is_string($email) || $email === '') {
            return;
        }

        $user = User::query()
            ->with('ownerRequest')
            ->where('email', $email)
            ->first();

        if ($user === null || $user->ownerRequest === null) {
            return;
        }

        $ownerRequest = $user->ownerRequest;

        if (
            ! $ownerRequest->isRejected()
            || $ownerRequest->rejection_seen_at === null
            || $ownerRequest->rejection_seen_at->greaterThan(now()->subDay())
        ) {
            return;
        }

        $this->archiveAndDeleteUser($user);
    }

    public function archiveAndDeleteUser(User $user): void
    {
        if ($user->trashed()) {
            return;
        }

        DB::transaction(function () use ($user): void {
            $archivedEmail = sprintf(
                'archived+%d+%s@hakone.local',
                $user->id,
                Str::lower(Str::random(12)),
            );

            $user->forceFill([
                'email' => $archivedEmail,
            ])->save();

            $user->delete();
        });
    }
}

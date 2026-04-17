<?php

namespace App\Services\Auth;

use App\Models\OwnerRequest;
use App\Models\User;
use App\Services\OwnerRequestService;

class OwnerAccessService
{
    public function __construct(private readonly OwnerRequestService $ownerRequestService) {}

    /**
     * @return array<string, mixed>|null
     */
    public function resolveBlockedState(?User $user): ?array
    {
        if ($user === null || ! $user->relationLoaded('ownerRequest')) {
            $user?->load('ownerRequest');
        }

        if ($user === null || $user->ownerRequest === null) {
            return null;
        }

        $ownerRequest = $user->ownerRequest;

        if ($ownerRequest->status === OwnerRequest::STATUS_APPROVED) {
            return null;
        }

        if ($ownerRequest->status === OwnerRequest::STATUS_REJECTED) {
            $ownerRequest = $this->ownerRequestService->markRejectedAsSeen($ownerRequest);
        }

        return [
            'status' => $ownerRequest->status,
            'reason' => $ownerRequest->rejection_reason,
            'rejected_at' => $ownerRequest->rejected_at?->toDateTimeString(),
            'rejection_seen_at' => $ownerRequest->rejection_seen_at?->toDateTimeString(),
        ];
    }

    public function shouldBlock(?User $user): bool
    {
        return $this->resolveBlockedState($user) !== null;
    }
}

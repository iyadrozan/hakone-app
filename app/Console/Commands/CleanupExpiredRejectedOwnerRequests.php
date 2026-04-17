<?php

namespace App\Console\Commands;

use App\Models\OwnerRequest;
use App\Services\OwnerRequestService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:cleanup-expired-rejected-owner-requests')]
#[Description('Soft delete rejected owner request accounts after the 24 hour grace period has elapsed')]
class CleanupExpiredRejectedOwnerRequests extends Command
{
    public function __construct(private readonly OwnerRequestService $ownerRequestService)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expiredOwnerRequests = OwnerRequest::query()
            ->with('user')
            ->where('status', OwnerRequest::STATUS_REJECTED)
            ->whereNotNull('rejection_seen_at')
            ->where('rejection_seen_at', '<=', now()->subDay())
            ->get();

        $deletedAccounts = 0;

        foreach ($expiredOwnerRequests as $ownerRequest) {
            if ($ownerRequest->user === null) {
                continue;
            }

            $this->ownerRequestService->archiveAndDeleteUser($ownerRequest->user);
            $deletedAccounts++;
        }

        $this->info(sprintf('%d akun calon owner expired dibersihkan.', $deletedAccounts));

        return self::SUCCESS;
    }
}

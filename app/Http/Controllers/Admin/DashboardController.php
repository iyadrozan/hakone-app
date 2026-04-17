<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OwnerRequest;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/dashboard', [
            'stats' => [
                'pending_requests' => OwnerRequest::query()->where('status', OwnerRequest::STATUS_PENDING)->count(),
                'contacted_requests' => OwnerRequest::query()->where('status', OwnerRequest::STATUS_CONTACTED)->count(),
                'approved_requests' => OwnerRequest::query()->where('status', OwnerRequest::STATUS_APPROVED)->count(),
                'rejected_requests' => OwnerRequest::query()->where('status', OwnerRequest::STATUS_REJECTED)->count(),
                'total_users' => User::query()->count(),
                'total_admins' => User::query()->admins()->count(),
                'total_owners' => User::query()->owners()->count(),
                'total_renters' => User::query()->renters()->count(),
                'expired_rejected_ready' => OwnerRequest::query()
                    ->where('status', OwnerRequest::STATUS_REJECTED)
                    ->whereNotNull('rejection_seen_at')
                    ->where('rejection_seen_at', '<=', now()->subDay())
                    ->count(),
            ],
        ]);
    }
}

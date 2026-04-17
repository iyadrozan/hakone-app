<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\OwnerAccessService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OwnerRequestStatusController extends Controller
{
    public function __construct(private readonly OwnerAccessService $ownerAccessService) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user()?->loadMissing('ownerRequest');
        $blockedState = $this->ownerAccessService->resolveBlockedState($user);

        abort_if($blockedState === null, 404);

        return Inertia::render('auth/owner-request-status', [
            'requestStatus' => $blockedState,
            'followupWhatsapp' => config('owner_request.followup_whatsapp'),
        ]);
    }
}

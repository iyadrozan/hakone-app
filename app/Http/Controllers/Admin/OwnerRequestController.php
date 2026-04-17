<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OwnerRequest;
use App\Services\OwnerRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OwnerRequestController extends Controller
{
    public function __construct(private readonly OwnerRequestService $ownerRequestService) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->trim()->value() ?: null;
        $search = $request->string('search')->trim()->value() ?: null;

        $ownerRequests = OwnerRequest::query()
            ->with(['user', 'contactedBy', 'approvedBy', 'rejectedBy'])
            ->when($search !== null, function ($query) use ($search): void {
                $query->whereHas('user', function ($userQuery) use ($search): void {
                    $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->latest('submitted_at')
            ->get()
            ->map(fn (OwnerRequest $ownerRequest): array => [
                'id' => $ownerRequest->id,
                'status' => $ownerRequest->status,
                'submitted_at' => $ownerRequest->submitted_at?->toDateTimeString(),
                'contacted_at' => $ownerRequest->contacted_at?->toDateTimeString(),
                'approved_at' => $ownerRequest->approved_at?->toDateTimeString(),
                'rejected_at' => $ownerRequest->rejected_at?->toDateTimeString(),
                'rejection_reason' => $ownerRequest->rejection_reason,
                'notes' => $ownerRequest->notes,
                'contacted_by_name' => $ownerRequest->contactedBy?->name,
                'approved_by_name' => $ownerRequest->approvedBy?->name,
                'rejected_by_name' => $ownerRequest->rejectedBy?->name,
                'user' => $ownerRequest->user !== null ? [
                    'id' => $ownerRequest->user->id,
                    'name' => $ownerRequest->user->name,
                    'email' => $ownerRequest->user->email,
                    'phone' => $ownerRequest->user->phone,
                ] : null,
            ])
            ->values()
            ->all();

        return Inertia::render('admin/owner-requests/index', [
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
            'summary' => [
                'pending' => OwnerRequest::query()->where('status', OwnerRequest::STATUS_PENDING)->count(),
                'contacted' => OwnerRequest::query()->where('status', OwnerRequest::STATUS_CONTACTED)->count(),
                'approved' => OwnerRequest::query()->where('status', OwnerRequest::STATUS_APPROVED)->count(),
                'rejected' => OwnerRequest::query()->where('status', OwnerRequest::STATUS_REJECTED)->count(),
            ],
            'ownerRequests' => $ownerRequests,
        ]);
    }

    public function contact(Request $request, OwnerRequest $ownerRequest): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->ownerRequestService->markContacted($ownerRequest, $request->user(), $validated['notes'] ?? null);

        return back()->with('success', 'Request owner ditandai sudah dihubungi.');
    }

    public function approve(Request $request, OwnerRequest $ownerRequest): RedirectResponse
    {
        $this->ownerRequestService->approve($ownerRequest, $request->user());

        return back()->with('success', 'Request owner berhasil disetujui.');
    }

    public function reject(Request $request, OwnerRequest $ownerRequest): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->ownerRequestService->reject($ownerRequest, $request->user(), $validated['rejection_reason'] ?? null);

        return back()->with('warning', 'Request owner ditolak.');
    }
}

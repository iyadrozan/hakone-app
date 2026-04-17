<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\OwnerRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly OwnerRequestService $ownerRequestService) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $role = $request->string('role')->toString();
        $requestStatus = $request->string('request_status')->toString();
        $allowedRoles = [User::ROLE_ADMIN, User::ROLE_OWNER, User::ROLE_RENTER];
        $allowedRequestStatuses = ['pending', 'contacted', 'approved', 'rejected'];

        return Inertia::render('admin/users/index', [
            'filters' => [
                'search' => $search !== '' ? $search : null,
                'role' => in_array($role, $allowedRoles, true) ? $role : null,
                'request_status' => in_array($requestStatus, $allowedRequestStatuses, true) ? $requestStatus : null,
            ],
            'users' => User::query()
                ->with('ownerRequest')
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($nestedQuery) use ($search): void {
                        $nestedQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
                })
                ->when(in_array($role, $allowedRoles, true), fn ($query) => $query->where('role', $role))
                ->when(in_array($requestStatus, $allowedRequestStatuses, true), function ($query) use ($requestStatus): void {
                    $query->whereHas('ownerRequest', fn ($ownerRequestQuery) => $ownerRequestQuery->where('status', $requestStatus));
                })
                ->latest()
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $user->role,
                    'owner_request_status' => $user->ownerRequest?->status,
                    'deleted_at' => $user->deleted_at?->toDateTimeString(),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::query()->create([
            ...$request->safe()->except(['password']),
            'password' => Hash::make($request->string('password')->value()),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User berhasil dibuat.');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('admin/users/edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
            ],
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->except(['password']);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->string('password')->value());
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ownerRequestService->archiveAndDeleteUser($user);

        return redirect()->route('admin.users.index')->with('warning', 'User berhasil dihapus.');
    }
}

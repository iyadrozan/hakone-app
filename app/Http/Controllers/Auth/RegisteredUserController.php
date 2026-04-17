<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OwnerRequestService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly OwnerRequestService $ownerRequestService) {}

    public function create(): Response
    {
        return Inertia::render('auth/register');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ownerRequestService->expireRejectedAccountIfNeededByEmail($request->string('email')->value());

        $validated = $request->validate([
            'intent' => ['required', Rule::in(['renter', 'owner_request'])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->withoutTrashed()],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_RENTER,
            'avatar' => null,
        ]);

        event(new Registered($user));

        if ($validated['intent'] === 'owner_request') {
            $this->ownerRequestService->createForUser($user);

            return redirect()
                ->route('login')
                ->with('success', 'Informasi Anda berhasil dikirim. Admin akan menghubungi via WhatsApp untuk langkah berikutnya.');
        }

        Auth::login($user);

        return redirect()->route('renter.dashboard');
    }
}

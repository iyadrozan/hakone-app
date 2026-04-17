<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreRenterRequest;
use App\Models\Property;
use App\Models\Renter;
use App\Models\Unit;
use App\Models\User;
use App\Services\RenterService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RenterController extends Controller
{
    public function __construct(private readonly RenterService $renterService) {}

    public function index(Property $property): Response
    {
        $this->ensurePropertyOwnership($property);

        $search = request()->string('search')->trim()->toString();
        $status = request()->string('status')->toString();
        $statusFilter = in_array($status, ['active', 'inactive'], true) ? $status : null;

        $renters = $this->renterService->getAllByProperty($property->id)
            ->filter(function (Renter $renter) use ($search, $statusFilter): bool {
                if ($statusFilter === 'active' && ! $renter->is_active) {
                    return false;
                }

                if ($statusFilter === 'inactive' && $renter->is_active) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $haystacks = [
                    $renter->user?->name,
                    $renter->user?->email,
                    $renter->unit?->name,
                    $renter->fullName(),
                ];

                foreach ($haystacks as $haystack) {
                    if (is_string($haystack) && str_contains(strtolower($haystack), strtolower($search))) {
                        return true;
                    }
                }

                return false;
            })
            ->values();

        return Inertia::render('owner/renters/index', [
            'property' => $this->transformProperty($property),
            'filters' => [
                'search' => $search !== '' ? $search : null,
                'status' => $statusFilter,
            ],
            'renters' => $renters
                ->map(fn (Renter $renter): array => $this->transformRenter($renter))
                ->values()
                ->all(),
        ]);
    }

    public function create(Property $property, Request $request): Response
    {
        $this->ensurePropertyOwnership($property);
        $selectedUnitId = $request->integer('unit_id');

        return Inertia::render('owner/renters/create', [
            'property' => $this->transformProperty($property),
            'availableUnits' => $property->units()
                ->available()
                ->orderBy('name')
                ->get()
                ->map(fn (Unit $unit): array => [
                    'id' => $unit->id,
                    'name' => $unit->name,
                    'type' => $unit->type,
                    'price' => $unit->price,
                    'price_formatted' => $unit->price_formatted,
                    'floor' => $unit->floor,
                ])
                ->values()
                ->all(),
            'selectedUnitId' => $selectedUnitId > 0 ? $selectedUnitId : null,
        ]);
    }

    public function lookupAccount(Property $property, Request $request): JsonResponse
    {
        $this->ensurePropertyOwnership($property);

        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        /** @var User|null $existingUser */
        $existingUser = User::query()
            ->with(['ownerRequest'])
            ->where('email', $validated['email'])
            ->first();

        if ($existingUser === null) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Email ini belum punya akun. Hakone akan membuat akun renter baru.',
            ]);
        }

        if ($existingUser->isAdmin() || $existingUser->isOwner()) {
            return response()->json([
                'status' => 'role_conflict',
                'message' => 'Email ini sudah dipakai akun admin atau owner dan tidak bisa dipakai sebagai penyewa.',
            ], 422);
        }

        $activeRenter = Renter::query()
            ->with(['property', 'unit'])
            ->where('user_id', $existingUser->id)
            ->where('is_active', true)
            ->first();

        if ($activeRenter !== null) {
            return response()->json([
                'status' => 'active_renter_conflict',
                'message' => 'Akun ini masih terdaftar sebagai penyewa aktif dan harus checkout dulu sebelum dipindahkan ke unit baru.',
                'renter' => [
                    'id' => $activeRenter->id,
                    'property_name' => $activeRenter->property?->name,
                    'unit_name' => $activeRenter->unit?->name,
                ],
            ], 422);
        }

        $latestRenter = Renter::query()
            ->with(['property', 'unit'])
            ->where('user_id', $existingUser->id)
            ->latest('updated_at')
            ->first();

        return response()->json([
            'status' => 'reusable',
            'message' => 'Akun penyewa ini sudah ada dan bisa dipakai lagi tanpa membuat akun baru.',
            'user' => [
                'id' => $existingUser->id,
                'name' => $existingUser->name,
                'email' => $existingUser->email,
                'phone' => $existingUser->phone,
            ],
            'last_renter' => $latestRenter !== null ? [
                'property_name' => $latestRenter->property?->name,
                'unit_name' => $latestRenter->unit?->name,
                'end_date' => $latestRenter->end_date?->toDateString(),
            ] : null,
        ]);
    }

    public function store(Property $property, StoreRenterRequest $request): RedirectResponse
    {
        $this->ensurePropertyOwnership($property);

        try {
            $this->renterService->create($request->validated(), $property);
        } catch (Exception $exception) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('owner.properties.renters.index', $property)
            ->with('success', 'Penyewa berhasil ditambahkan');
    }

    public function show(Property $property, Renter $renter): Response
    {
        $this->ensurePropertyOwnership($property);
        $this->ensureRenterBelongsToProperty($property, $renter);

        return Inertia::render('owner/renters/show', [
            'property' => $this->transformProperty($property),
            'renter' => $this->transformRenter($renter->loadMissing(['user', 'unit'])),
            'transactions' => $renter->transactions()
                ->with(['property', 'unit'])
                ->latest()
                ->get()
                ->map(fn ($transaction): array => [
                    'id' => $transaction->id,
                    'invoice_number' => $transaction->invoice_number,
                    'amount_formatted' => $transaction->amount_formatted,
                    'status' => $transaction->status,
                    'month' => $transaction->month,
                    'year' => $transaction->year,
                    'due_date' => $transaction->due_date?->toDateString(),
                    'paid_at' => $transaction->paid_at?->toDateTimeString(),
                    'payment_method' => $transaction->payment_method,
                    'unit' => $transaction->unit !== null ? [
                        'id' => $transaction->unit->id,
                        'name' => $transaction->unit->name,
                    ] : null,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function edit(Property $property, Renter $renter): Response
    {
        $this->ensurePropertyOwnership($property);
        $this->ensureRenterBelongsToProperty($property, $renter);

        return Inertia::render('owner/renters/edit', [
            'property' => $this->transformProperty($property),
            'renter' => $this->transformRenter($renter->loadMissing(['user', 'unit'])),
        ]);
    }

    public function update(Property $property, Renter $renter, Request $request): RedirectResponse
    {
        $this->ensurePropertyOwnership($property);
        $this->ensureRenterBelongsToProperty($property, $renter);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'id_card_number' => ['nullable', 'string', 'max:20'],
            'emergency_contact_name' => ['nullable', 'string', 'max:100'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->renterService->update($renter, $validated);

        return redirect()
            ->route('owner.properties.renters.show', [$property, $renter])
            ->with('success', 'Penyewa berhasil diperbarui');
    }

    public function checkout(Property $property, Renter $renter): RedirectResponse
    {
        $this->ensurePropertyOwnership($property);
        $this->ensureRenterBelongsToProperty($property, $renter);

        $this->renterService->checkout($renter);

        return redirect()
            ->route('owner.properties.renters.index', $property)
            ->with('success', 'Penyewa berhasil dikeluarkan');
    }

    private function ensurePropertyOwnership(Property $property): void
    {
        abort_if($property->owner_id !== auth()->id(), 404);
    }

    private function ensureRenterBelongsToProperty(Property $property, Renter $renter): void
    {
        abort_if($renter->property_id !== $property->id, 404);
    }

    /**
     * @return array<string, int|string|null>
     */
    private function transformProperty(Property $property): array
    {
        return [
            'id' => $property->id,
            'name' => $property->name,
            'city' => $property->city,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformRenter(Renter $renter): array
    {
        return [
            'id' => $renter->id,
            'property_id' => $renter->property_id,
            'unit_id' => $renter->unit_id,
            'id_card_number' => $renter->id_card_number,
            'emergency_contact_name' => $renter->emergency_contact_name,
            'emergency_contact_phone' => $renter->emergency_contact_phone,
            'start_date' => $renter->start_date?->toDateString(),
            'end_date' => $renter->end_date?->toDateString(),
            'is_active' => $renter->is_active,
            'notes' => $renter->notes,
            'full_name' => $renter->fullName(),
            'user' => $renter->user !== null ? [
                'id' => $renter->user->id,
                'name' => $renter->user->name,
                'email' => $renter->user->email,
                'phone' => $renter->user->phone,
            ] : null,
            'unit' => $renter->is_active && $renter->unit !== null ? [
                'id' => $renter->unit->id,
                'name' => $renter->unit->name,
                'status' => $renter->unit->status,
                'price' => $renter->unit->price,
                'price_formatted' => $renter->unit->price_formatted,
                'type' => $renter->unit->type,
            ] : null,
            'last_unit' => $renter->unit !== null ? [
                'id' => $renter->unit->id,
                'name' => $renter->unit->name,
                'type' => $renter->unit->type,
            ] : null,
        ];
    }
}

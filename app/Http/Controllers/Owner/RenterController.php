<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreRenterRequest;
use App\Models\Property;
use App\Models\Renter;
use App\Models\Unit;
use App\Services\RenterService;
use Exception;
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

        return Inertia::render('owner/renters/index', [
            'property' => $this->transformProperty($property),
            'renters' => $this->renterService->getAllByProperty($property->id)
                ->map(fn (Renter $renter): array => $this->transformRenter($renter))
                ->values()
                ->all(),
        ]);
    }

    public function create(Property $property): Response
    {
        $this->ensurePropertyOwnership($property);

        return Inertia::render('owner/renters/create', [
            'property' => $this->transformProperty($property),
            'availableUnits' => $property->units()
                ->available()
                ->orderBy('name')
                ->get()
                ->map(fn (Unit $unit): array => [
                    'id' => $unit->id,
                    'name' => $unit->name,
                    'price' => $unit->price,
                    'price_formatted' => $unit->price_formatted,
                    'floor' => $unit->floor,
                ])
                ->values()
                ->all(),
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
            ->route('owner.properties.renters.index', $property)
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
            'unit' => $renter->unit !== null ? [
                'id' => $renter->unit->id,
                'name' => $renter->unit->name,
                'status' => $renter->unit->status,
                'price' => $renter->unit->price,
                'price_formatted' => $renter->unit->price_formatted,
            ] : null,
        ];
    }
}

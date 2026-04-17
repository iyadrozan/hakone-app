<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreUnitRequest;
use App\Http\Requests\Owner\UpdateUnitRequest;
use App\Models\Property;
use App\Models\Renter;
use App\Models\Unit;
use App\Services\UnitService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    public function __construct(private readonly UnitService $unitService) {}

    public function index(Property $property): Response
    {
        $this->ensurePropertyOwnership($property);

        return Inertia::render('owner/units/index', [
            'property' => $this->transformProperty($property),
            'units' => $this->unitService->getAllByProperty($property)
                ->map(fn (Unit $unit): array => $this->transformUnitSummary($unit))
                ->values()
                ->all(),
        ]);
    }

    public function create(Property $property): Response
    {
        $this->ensurePropertyOwnership($property);

        return Inertia::render('owner/units/create', [
            'property' => [
                'id' => $property->id,
                'name' => $property->name,
            ],
        ]);
    }

    public function store(Property $property, StoreUnitRequest $request): RedirectResponse
    {
        $this->ensurePropertyOwnership($property);

        $unit = $this->unitService->create($property, $request->validated(), $request->file('photo'));

        return redirect()
            ->route('owner.properties.units.show', [$property, $unit])
            ->with('success', 'Unit berhasil ditambahkan');
    }

    public function show(Property $property, Unit $unit): Response
    {
        $this->ensurePropertyOwnership($property);
        $this->ensureUnitBelongsToProperty($property, $unit);

        $unit->loadMissing(['renter.user', 'renters.user']);

        return Inertia::render('owner/units/show', [
            'property' => $this->transformProperty($property),
            'unit' => $this->transformUnitDetail($unit),
        ]);
    }

    public function edit(Property $property, Unit $unit): Response
    {
        $this->ensurePropertyOwnership($property);
        $this->ensureUnitBelongsToProperty($property, $unit);

        return Inertia::render('owner/units/edit', [
            'property' => [
                'id' => $property->id,
                'name' => $property->name,
            ],
            'unit' => $this->transformUnitDetail($unit->loadMissing(['renter.user', 'renters.user'])),
        ]);
    }

    public function update(Property $property, Unit $unit, UpdateUnitRequest $request): RedirectResponse
    {
        $this->ensurePropertyOwnership($property);
        $this->ensureUnitBelongsToProperty($property, $unit);

        $this->unitService->update($unit, $request->validated(), $request->file('photo'));

        return redirect()
            ->route('owner.properties.units.show', [$property, $unit])
            ->with('success', 'Unit berhasil diperbarui');
    }

    public function destroy(Property $property, Unit $unit): RedirectResponse
    {
        $this->ensurePropertyOwnership($property);
        $this->ensureUnitBelongsToProperty($property, $unit);

        try {
            $this->unitService->delete($unit);
        } catch (Exception $exception) {
            return redirect()
                ->route('owner.properties.units.index', $property)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('owner.properties.units.index', $property)
            ->with('success', 'Unit berhasil dihapus');
    }

    private function ensurePropertyOwnership(Property $property): void
    {
        abort_unless($property->owner_id === auth()->id(), 403);
    }

    private function ensureUnitBelongsToProperty(Property $property, Unit $unit): void
    {
        abort_unless($unit->property_id === $property->id, 404);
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
    private function transformUnitSummary(Unit $unit): array
    {
        return [
            'id' => $unit->id,
            'property_id' => $unit->property_id,
            'name' => $unit->name,
            'type' => $unit->type,
            'description' => $unit->description,
            'price' => $unit->price,
            'price_formatted' => $unit->price_formatted,
            'status' => $unit->status,
            'floor' => $unit->floor,
            'facilities' => $unit->facilities,
            'photo' => $unit->photo,
            'photo_url' => $unit->photo_url,
            'renter' => $unit->renter !== null ? [
                'id' => $unit->renter->id,
                'name' => $unit->renter->user?->name,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformUnitDetail(Unit $unit): array
    {
        return [
            ...$this->transformUnitSummary($unit),
            'current_renter' => $unit->renter !== null ? [
                'id' => $unit->renter->id,
                'name' => $unit->renter->user?->name,
                'email' => $unit->renter->user?->email,
                'start_date' => $unit->renter->start_date?->toDateString(),
            ] : null,
            'renter_history' => $unit->renters
                ->map(fn (Renter $renter): array => [
                    'id' => $renter->id,
                    'name' => $renter->user?->name,
                    'email' => $renter->user?->email,
                    'start_date' => $renter->start_date?->toDateString(),
                    'end_date' => $renter->end_date?->toDateString(),
                    'is_active' => $renter->is_active,
                ])
                ->values()
                ->all(),
        ];
    }
}

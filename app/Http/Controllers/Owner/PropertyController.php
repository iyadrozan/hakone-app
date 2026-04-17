<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StorePropertyRequest;
use App\Http\Requests\Owner\UpdatePropertyRequest;
use App\Models\Property;
use App\Models\Renter;
use App\Models\Transaction;
use App\Models\Unit;
use App\Services\Owner\PropertyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function __construct(private readonly PropertyService $propertyService) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $properties = $this->propertyService->paginateByOwner($request->user()->id, $search !== '' ? $search : null);

        return Inertia::render('owner/properties/index', [
            'properties' => [
                'data' => $properties->getCollection()
                    ->map(fn (Property $property): array => $this->transformPropertyForIndex($property))
                    ->values()
                    ->all(),
                'links' => $properties->linkCollection()->map(fn (array $link): array => [
                    'url' => $link['url'],
                    'label' => $link['label'],
                    'active' => $link['active'],
                ])->values()->all(),
                'meta' => [
                    'current_page' => $properties->currentPage(),
                    'last_page' => $properties->lastPage(),
                    'total' => $properties->total(),
                ],
            ],
            'filters' => [
                'search' => $search !== '' ? $search : null,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('owner/properties/create', [
            'propertyTypes' => $this->propertyService->getPropertyTypeOptions()
                ->map(fn ($propertyType): array => [
                    'id' => $propertyType->id,
                    'name' => $propertyType->name,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function store(StorePropertyRequest $request): RedirectResponse
    {
        $this->propertyService->createForOwner(
            $request->user(),
            $request->validated(),
            $request->file('cover_image'),
        );

        return redirect()
            ->route('owner.properties.index')
            ->with('success', 'Properti berhasil ditambahkan');
    }

    public function show(Property $property): Response
    {
        $this->ensurePropertyOwnership($property);
        $property->loadMissing('propertyType');

        return Inertia::render('owner/properties/show', [
            'property' => $this->transformPropertyForDetail($property),
        ]);
    }

    public function edit(Property $property): Response
    {
        $this->ensurePropertyOwnership($property);
        $property->loadMissing('propertyType');

        return Inertia::render('owner/properties/edit', [
            'property' => $this->transformPropertyForDetail($property),
            'propertyTypes' => $this->propertyService->getPropertyTypeOptions()
                ->map(fn ($propertyType): array => [
                    'id' => $propertyType->id,
                    'name' => $propertyType->name,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        $this->ensurePropertyOwnership($property);

        $this->propertyService->update(
            $property,
            $request->validated(),
            $request->file('cover_image'),
        );

        return redirect()
            ->route('owner.properties.index')
            ->with('success', 'Properti berhasil diperbarui');
    }

    public function destroy(Property $property): RedirectResponse
    {
        $this->ensurePropertyOwnership($property);
        $this->propertyService->delete($property);

        return redirect()
            ->route('owner.properties.index')
            ->with('success', 'Properti berhasil dihapus');
    }

    private function ensurePropertyOwnership(Property $property): void
    {
        abort_unless($property->owner_id === auth()->id(), 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function transformPropertyForIndex(Property $property): array
    {
        return [
            'id' => $property->id,
            'name' => $property->name,
            'slug' => $property->slug,
            'city' => $property->city,
            'status' => $property->status,
            'units_count' => $property->units_count,
            'propertyType' => $property->propertyType !== null ? [
                'id' => $property->propertyType->id,
                'name' => $property->propertyType->name,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformPropertyForDetail(Property $property): array
    {
        $unitsCount = Unit::query()->where('property_id', $property->id)->count();
        $occupiedUnitsCount = Unit::query()->where('property_id', $property->id)->where('status', Unit::STATUS_OCCUPIED)->count();
        $activeRentersCount = Renter::query()->where('property_id', $property->id)->where('is_active', true)->count();
        $pendingTransactionsCount = Transaction::query()
            ->where('property_id', $property->id)
            ->whereIn('status', [Transaction::STATUS_PENDING, Transaction::STATUS_OVERDUE])
            ->count();

        return [
            'id' => $property->id,
            'name' => $property->name,
            'slug' => $property->slug,
            'property_type_id' => $property->property_type_id,
            'address' => $property->address,
            'city' => $property->city,
            'description' => $property->description,
            'cover_image' => $property->cover_image,
            'status' => $property->status,
            'stats' => [
                'units_count' => $unitsCount,
                'occupied_units_count' => $occupiedUnitsCount,
                'available_units_count' => max($unitsCount - $occupiedUnitsCount, 0),
                'active_renters_count' => $activeRentersCount,
                'pending_transactions_count' => $pendingTransactionsCount,
            ],
            'propertyType' => $property->propertyType !== null ? [
                'id' => $property->propertyType->id,
                'name' => $property->propertyType->name,
            ] : null,
        ];
    }
}

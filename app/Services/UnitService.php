<?php

namespace App\Services;

use App\Models\Property;
use App\Models\Unit;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class UnitService
{
    /**
     * @return Collection<int, Unit>
     */
    public function getAllByProperty(Property $property): Collection
    {
        return $property->units()
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Property $property, array $data): Unit
    {
        $payload = Arr::except($data, ['property_id']);
        $payload['property_id'] = $property->id;

        /** @var Unit $unit */
        $unit = Unit::query()->create($payload);

        return $unit;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Unit $unit, array $data): Unit
    {
        $payload = Arr::except($data, ['property_id']);

        $unit->fill($payload);
        $unit->save();

        return $unit->refresh();
    }

    /**
     * @throws Exception
     */
    public function delete(Unit $unit): void
    {
        if ($unit->isOccupied()) {
            throw new Exception('Unit tidak bisa dihapus karena sedang ditempati');
        }

        $unit->delete();
    }
}

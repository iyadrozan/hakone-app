<?php

namespace App\Services;

use App\Models\Property;
use App\Models\Unit;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class UnitService
{
    /**
     * @return Collection<int, Unit>
     */
    public function getAllByProperty(Property $property): Collection
    {
        return $property->units()
            ->with(['renter.user'])
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Property $property, array $data, ?UploadedFile $photo = null): Unit
    {
        $payload = Arr::except($data, ['property_id', 'photo']);
        $payload['property_id'] = $property->id;
        $payload['photo'] = $this->storePhoto($photo);

        /** @var Unit $unit */
        $unit = Unit::query()->create($payload);

        return $unit->load(['renter.user']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Unit $unit, array $data, ?UploadedFile $photo = null): Unit
    {
        $payload = Arr::except($data, ['property_id', 'photo']);

        if ($photo !== null) {
            $this->deletePhoto($unit->photo);
            $payload['photo'] = $this->storePhoto($photo);
        }

        $unit->fill($payload);
        $unit->save();

        return $unit->refresh()->load(['renter.user']);
    }

    /**
     * @throws Exception
     */
    public function delete(Unit $unit): void
    {
        if ($unit->isOccupied()) {
            throw new Exception('Unit tidak bisa dihapus karena sedang ditempati');
        }

        $this->deletePhoto($unit->photo);
        $unit->delete();
    }

    private function storePhoto(?UploadedFile $photo): ?string
    {
        if ($photo === null) {
            return null;
        }

        return $photo->store('units/photos', 'public');
    }

    private function deletePhoto(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}

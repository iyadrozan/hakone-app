<?php

namespace App\Services\Owner;

use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class PropertyService
{
    /**
     * @return Collection<int, Property>
     */
    public function getAllByOwner(int|string $ownerId): Collection
    {
        return Property::query()
            ->byOwner($ownerId)
            ->with('propertyType')
            ->withCount('units')
            ->latest('id')
            ->get();
    }

    public function paginateByOwner(int|string $ownerId, ?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        return Property::query()
            ->byOwner($ownerId)
            ->with('propertyType')
            ->withCount('units')
            ->when(filled($search), function ($query) use ($search): void {
                $query->where(function ($propertyQuery) use ($search): void {
                    $propertyQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, PropertyType>
     */
    public function getPropertyTypeOptions(): Collection
    {
        return PropertyType::query()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createForOwner(User $owner, array $attributes, ?UploadedFile $coverImage = null): Property
    {
        $payload = Arr::except($attributes, ['cover_image']);
        $payload['owner_id'] = $owner->id;
        $payload['cover_image'] = $this->storeCoverImage($coverImage);

        /** @var Property $property */
        $property = Property::query()->create($payload);

        return $property->load('propertyType');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Property $property, array $attributes, ?UploadedFile $coverImage = null): Property
    {
        $payload = Arr::except($attributes, ['cover_image']);

        if ($coverImage !== null) {
            $this->deleteCoverImage($property->cover_image);
            $payload['cover_image'] = $this->storeCoverImage($coverImage);
        }

        $property->fill($payload);
        $property->save();

        return $property->load('propertyType');
    }

    public function delete(Property $property): void
    {
        $this->deleteCoverImage($property->cover_image);
        $property->delete();
    }

    private function storeCoverImage(?UploadedFile $coverImage): ?string
    {
        if ($coverImage === null) {
            return null;
        }

        return $coverImage->store('properties/covers', 'public');
    }

    private function deleteCoverImage(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}

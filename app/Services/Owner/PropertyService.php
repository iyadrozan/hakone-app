<?php

namespace App\Services\Owner;

use App\Models\Property;
use Illuminate\Database\Eloquent\Collection;

class PropertyService
{
    /**
     * @return Collection<int, Property>
     */
    public function getAllByOwner(int|string $ownerId): Collection
    {
        return Property::query()
            ->byOwner($ownerId)
            ->latest('id')
            ->get();
    }
}

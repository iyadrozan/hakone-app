<?php

namespace App\Services;

use App\Models\Property;
use App\Models\Renter;
use App\Models\Unit;
use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RenterService
{
    /**
     * @return Collection<int, Renter>
     */
    public function getAllByProperty(int $propertyId): Collection
    {
        return Renter::query()
            ->where('property_id', $propertyId)
            ->with(['user', 'unit'])
            ->join('users', 'users.id', '=', 'renters.user_id')
            ->orderBy('users.name')
            ->select('renters.*')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws Exception
     */
    public function create(array $data, Property $property): Renter
    {
        return DB::transaction(function () use ($data, $property): Renter {
            $unit = Unit::query()
                ->whereBelongsTo($property)
                ->findOrFail($data['unit_id']);

            if (! $unit->isAvailable()) {
                throw new Exception('Unit sudah ditempati');
            }

            /** @var User $user */
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => User::ROLE_RENTER,
                'phone' => $data['phone'] ?? null,
            ]);

            /** @var Renter $renter */
            $renter = Renter::query()->create([
                ...Arr::except($data, ['name', 'email', 'password', 'password_confirmation', 'phone', 'property_id']),
                'user_id' => $user->id,
                'unit_id' => $unit->id,
                'property_id' => $property->id,
            ]);

            $unit->update([
                'status' => Unit::STATUS_OCCUPIED,
            ]);

            return $renter->load(['user', 'unit']);
        });
    }

    public function checkout(Renter $renter): void
    {
        DB::transaction(function () use ($renter): void {
            if ($renter->unit !== null) {
                $renter->unit->update([
                    'status' => Unit::STATUS_AVAILABLE,
                ]);
            }

            $renter->fill([
                'unit_id' => null,
                'is_active' => false,
                'end_date' => today(),
            ]);

            $renter->save();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Renter $renter, array $data): Renter
    {
        return DB::transaction(function () use ($renter, $data): Renter {
            $renter->user()->update([
                'name' => $data['name'] ?? $renter->user?->name,
                'phone' => $data['phone'] ?? $renter->user?->phone,
            ]);

            $renter->fill(Arr::except($data, ['name', 'phone', 'email', 'password', 'unit_id', 'property_id', 'user_id']));
            $renter->save();

            return $renter->refresh()->load(['user', 'unit']);
        });
    }
}

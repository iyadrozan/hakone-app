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

            /** @var User|null $existingUser */
            $existingUser = User::query()->where('email', $data['email'])->first();

            if ($existingUser?->isOwner()) {
                throw new Exception('Email ini sudah dipakai akun owner dan tidak bisa digunakan sebagai penyewa.');
            }

            if ($existingUser !== null && Renter::query()->where('user_id', $existingUser->id)->where('is_active', true)->exists()) {
                throw new Exception('User dengan email ini masih terdaftar sebagai penyewa aktif.');
            }

            if ($existingUser !== null) {
                $existingUser->fill([
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? $existingUser->phone,
                    'role' => User::ROLE_RENTER,
                ]);
                $existingUser->save();
                $user = $existingUser;
            } else {
                if (blank($data['password'] ?? null)) {
                    throw new Exception('Password wajib diisi untuk akun baru.');
                }

                /** @var User $user */
                $user = User::query()->create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make((string) $data['password']),
                    'role' => User::ROLE_RENTER,
                    'phone' => $data['phone'] ?? null,
                ]);
            }

            /** @var Renter $renter */
            $renter = Renter::query()->create([
                ...Arr::except($data, ['name', 'email', 'password', 'password_confirmation', 'phone', 'property_id']),
                'user_id' => $user->id,
                'unit_id' => $unit->id,
                'property_id' => $property->id,
                'is_active' => true,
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

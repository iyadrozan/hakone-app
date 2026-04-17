<?php

use App\Models\Property;
use App\Models\Renter;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('owner can lookup an existing reusable renter account by email', function () {
    $owner = User::query()->create([
        'name' => 'Owner Lookup',
        'email' => 'owner-lookup@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_OWNER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Merdeka',
        'address' => 'Jl. Merdeka No. 17',
        'city' => 'Bandung',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $user = User::query()->create([
        'name' => 'Shayna Existing',
        'email' => 'shayna-existing@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_RENTER,
        'phone' => '08137770000',
    ]);

    Renter::query()->create([
        'user_id' => $user->id,
        'property_id' => $property->id,
        'unit_id' => null,
        'start_date' => today()->subMonths(2)->toDateString(),
        'end_date' => today()->subMonth()->toDateString(),
        'is_active' => false,
    ]);

    $this->actingAs($owner)
        ->getJson(route('owner.properties.renters.lookup-account', [$property, 'email' => $user->email]))
        ->assertOk()
        ->assertJson([
            'status' => 'reusable',
            'user' => [
                'email' => $user->email,
                'name' => 'Shayna Existing',
            ],
        ]);
});

test('owner lookup reports conflict when renter account is still active elsewhere', function () {
    $owner = User::query()->create([
        'name' => 'Owner Conflict',
        'email' => 'owner-conflict@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_OWNER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Asia Afrika',
        'address' => 'Jl. Asia Afrika No. 1',
        'city' => 'Bandung',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $otherProperty = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Cihampelas',
        'address' => 'Jl. Cihampelas No. 2',
        'city' => 'Bandung',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $unit = Unit::query()->create([
        'property_id' => $otherProperty->id,
        'name' => 'Unit A1',
        'price' => 1200000,
        'status' => Unit::STATUS_OCCUPIED,
    ]);

    $user = User::query()->create([
        'name' => 'Renter Active',
        'email' => 'renter-active@hakone.test',
        'password' => Hash::make('password123'),
        'role' => User::ROLE_RENTER,
    ]);

    Renter::query()->create([
        'user_id' => $user->id,
        'property_id' => $otherProperty->id,
        'unit_id' => $unit->id,
        'start_date' => today()->subWeek()->toDateString(),
        'is_active' => true,
    ]);

    $this->actingAs($owner)
        ->getJson(route('owner.properties.renters.lookup-account', [$property, 'email' => $user->email]))
        ->assertStatus(422)
        ->assertJson([
            'status' => 'active_renter_conflict',
        ]);
});

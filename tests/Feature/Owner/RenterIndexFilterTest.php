<?php

use App\Models\Property;
use App\Models\Renter;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('owner can filter renters by search and status', function () {
    $owner = User::query()->create([
        'name' => 'Owner Filter',
        'email' => 'owner-renter-filter@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Filter',
        'address' => 'Jl. Filter No. 1',
        'city' => 'Makassar',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $activeUnit = Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Unit A',
        'type' => 'Standard',
        'price' => 1000000,
        'status' => Unit::STATUS_OCCUPIED,
    ]);

    $inactiveUnit = Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Unit B',
        'type' => 'Deluxe',
        'price' => 1500000,
        'status' => Unit::STATUS_AVAILABLE,
    ]);

    $activeUser = User::query()->create([
        'name' => 'Shayna Aktif',
        'email' => 'shayna-active@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_RENTER,
    ]);

    $inactiveUser = User::query()->create([
        'name' => 'Nadya Inactive',
        'email' => 'nadya-inactive@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_RENTER,
    ]);

    Renter::query()->create([
        'user_id' => $activeUser->id,
        'unit_id' => $activeUnit->id,
        'property_id' => $property->id,
        'is_active' => true,
    ]);

    Renter::query()->create([
        'user_id' => $inactiveUser->id,
        'unit_id' => $inactiveUnit->id,
        'property_id' => $property->id,
        'is_active' => false,
    ]);

    $this->actingAs($owner)
        ->get(route('owner.properties.renters.index', [$property, 'search' => 'shayna', 'status' => 'active']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('owner/renters/index')
            ->where('filters.search', 'shayna')
            ->where('filters.status', 'active')
            ->has('renters', 1)
            ->where('renters.0.user.name', 'Shayna Aktif')
        );
});

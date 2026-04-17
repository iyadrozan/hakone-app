<?php

use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('owner property index shows real units_count from related units', function () {
    $owner = User::query()->create([
        'name' => 'Owner Property Count',
        'email' => 'owner-property-count@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Unit Count',
        'address' => 'Jl. Unit Count No. 1',
        'city' => 'Makassar',
        'status' => Property::STATUS_ACTIVE,
    ]);

    Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Unit A',
        'type' => 'Standard',
        'price' => 1000000,
        'status' => Unit::STATUS_AVAILABLE,
    ]);

    Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Unit B',
        'type' => 'Deluxe',
        'price' => 1500000,
        'status' => Unit::STATUS_OCCUPIED,
    ]);

    $this->actingAs($owner)
        ->get(route('owner.properties.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('owner/properties/index')
            ->has('properties.data', 1)
            ->where('properties.data.0.units_count', 2)
        );
});

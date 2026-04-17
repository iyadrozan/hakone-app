<?php

use App\Models\Property;
use App\Models\Renter;
use App\Models\Unit;
use App\Models\User;
use App\Services\RenterService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('renter service reuses an existing user account by email', function () {
    $owner = User::query()->create([
        'name' => 'Owner Hakone',
        'email' => 'owner-renter-lifecycle@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Dago',
        'address' => 'Jl. Dago No. 10',
        'city' => 'Bandung',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $unit = Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Kamar A1',
        'type' => 'Standard',
        'price' => 1500000,
        'status' => Unit::STATUS_AVAILABLE,
    ]);

    $existingUser = User::query()->create([
        'name' => 'Shayna Lama',
        'email' => 'shayna-reuse@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_RENTER,
        'phone' => '0800000000',
    ]);

    $renter = app(RenterService::class)->create([
        'name' => 'Shayna Baru',
        'email' => $existingUser->email,
        'phone' => '08123456789',
        'unit_id' => $unit->id,
        'start_date' => today()->toDateString(),
        'notes' => 'Reuse account existing',
    ], $property);

    expect($renter->user_id)->toBe($existingUser->id)
        ->and($renter->unit_id)->toBe($unit->id)
        ->and($renter->is_active)->toBeTrue()
        ->and($existingUser->fresh()?->name)->toBe('Shayna Baru')
        ->and($existingUser->fresh()?->phone)->toBe('08123456789')
        ->and($unit->fresh()?->status)->toBe(Unit::STATUS_OCCUPIED);
});

test('checkout keeps renter unit history while freeing the unit', function () {
    $owner = User::query()->create([
        'name' => 'Owner Checkout',
        'email' => 'owner-checkout@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Braga',
        'address' => 'Jl. Braga No. 7',
        'city' => 'Bandung',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $unit = Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Kamar B2',
        'type' => 'Deluxe',
        'price' => 2000000,
        'status' => Unit::STATUS_OCCUPIED,
    ]);

    $user = User::query()->create([
        'name' => 'Renter Checkout',
        'email' => 'renter-checkout@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_RENTER,
    ]);

    $renter = Renter::query()->create([
        'user_id' => $user->id,
        'unit_id' => $unit->id,
        'property_id' => $property->id,
        'start_date' => today()->subMonth()->toDateString(),
        'is_active' => true,
    ]);

    app(RenterService::class)->checkout($renter);

    $renter->refresh();
    $unit->refresh();

    expect($renter->unit_id)->toBe($unit->id)
        ->and($renter->is_active)->toBeFalse()
        ->and($renter->end_date?->toDateString())->toBe(today()->toDateString())
        ->and($unit->status)->toBe(Unit::STATUS_AVAILABLE);
});

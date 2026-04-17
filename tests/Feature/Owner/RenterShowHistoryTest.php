<?php

use App\Models\Property;
use App\Models\Renter;
use App\Models\Transaction;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('owner renter detail page includes transaction history for the renter', function () {
    $owner = User::query()->create([
        'name' => 'Owner History',
        'email' => 'owner-renter-history@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $renterUser = User::query()->create([
        'name' => 'Renter History',
        'email' => 'renter-history@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_RENTER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos History',
        'address' => 'Jl. History No. 1',
        'city' => 'Makassar',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $unit = Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Unit H1',
        'type' => 'Standard',
        'price' => 1300000,
        'status' => Unit::STATUS_OCCUPIED,
    ]);

    $renter = Renter::query()->create([
        'user_id' => $renterUser->id,
        'unit_id' => $unit->id,
        'property_id' => $property->id,
        'is_active' => true,
    ]);

    Transaction::query()->create([
        'renter_id' => $renter->id,
        'unit_id' => $unit->id,
        'property_id' => $property->id,
        'invoice_number' => 'INV-202604-0999',
        'amount' => 1300000,
        'month' => 4,
        'year' => 2026,
        'due_date' => today()->addDays(3),
        'status' => Transaction::STATUS_PENDING,
        'midtrans_order_id' => 'HAKONE-INV-202604-0999',
    ]);

    $this->actingAs($owner)
        ->get(route('owner.properties.renters.show', [$property, $renter]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('owner/renters/show')
            ->has('transactions', 1)
            ->where('transactions.0.invoice_number', 'INV-202604-0999')
            ->where('transactions.0.status', Transaction::STATUS_PENDING)
        );
});

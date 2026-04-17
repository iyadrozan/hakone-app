<?php

use App\Models\Property;
use App\Models\Renter;
use App\Models\Transaction;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('owner dashboard exposes overdue invoice and renter quick access data', function () {
    $owner = User::query()->create([
        'name' => 'Owner Dashboard',
        'email' => 'owner-dashboard-quick-access@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $renterUser = User::query()->create([
        'name' => 'Shayna Overdue',
        'email' => 'shayna-overdue@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_RENTER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Dashboard',
        'address' => 'Jl. Dashboard No. 1',
        'city' => 'Makassar',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $unit = Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Unit D1',
        'type' => 'Standard',
        'price' => 1400000,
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
        'invoice_number' => 'INV-202604-3001',
        'amount' => 1400000,
        'month' => 4,
        'year' => 2026,
        'due_date' => today()->subDays(4),
        'status' => Transaction::STATUS_OVERDUE,
        'midtrans_order_id' => 'HAKONE-INV-202604-3001',
    ]);

    $this->actingAs($owner)
        ->get(route('owner.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('owner/dashboard')
            ->where('stats.overdue_invoices', 1)
            ->where('stats.overdue_renters', 1)
            ->has('overdue_renters', 1)
            ->where('overdue_renters.0.id', $renter->id)
            ->where('overdue_renters.0.property.id', $property->id)
            ->where('overdue_renters.0.overdue_invoices_count', 1)
        );
});

<?php

use App\Models\Property;
use App\Models\Renter;
use App\Models\Transaction;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('owner can filter transactions by status on property billing page', function () {
    $owner = User::query()->create([
        'name' => 'Owner Billing',
        'email' => 'owner-billing-filter@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $renterUser = User::query()->create([
        'name' => 'Renter Billing',
        'email' => 'renter-billing-filter@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_RENTER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Billing',
        'address' => 'Jl. Billing No. 1',
        'city' => 'Makassar',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $unit = Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Unit T1',
        'type' => 'Standard',
        'price' => 1200000,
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
        'invoice_number' => 'INV-202604-0001',
        'amount' => 1200000,
        'month' => 4,
        'year' => 2026,
        'due_date' => today()->addDays(7),
        'status' => Transaction::STATUS_PENDING,
        'midtrans_order_id' => 'HAKONE-INV-202604-0001',
    ]);

    Transaction::query()->create([
        'renter_id' => $renter->id,
        'unit_id' => $unit->id,
        'property_id' => $property->id,
        'invoice_number' => 'INV-202604-0002',
        'amount' => 1200000,
        'month' => 3,
        'year' => 2026,
        'due_date' => today()->subDays(10),
        'paid_at' => now(),
        'status' => Transaction::STATUS_PAID,
        'midtrans_order_id' => 'HAKONE-INV-202604-0002',
    ]);

    $this->actingAs($owner)
        ->get(route('owner.properties.transactions.index', [$property, 'status' => Transaction::STATUS_PAID]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('owner/transactions/index')
            ->where('filters.status', Transaction::STATUS_PAID)
            ->has('transactions', 1)
            ->where('transactions.0.status', Transaction::STATUS_PAID)
            ->where('summary.pending', 1)
            ->where('summary.paid', 1)
        );
});

test('owner can filter transactions by billing period and due date range', function () {
    $owner = User::query()->create([
        'name' => 'Owner Billing Date',
        'email' => 'owner-billing-date@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $renterUser = User::query()->create([
        'name' => 'Renter Billing Date',
        'email' => 'renter-billing-date@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_RENTER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Billing Date',
        'address' => 'Jl. Billing Date No. 1',
        'city' => 'Makassar',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $unit = Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Unit TD1',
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
        'invoice_number' => 'INV-202601-0001',
        'amount' => 1300000,
        'month' => 1,
        'year' => 2026,
        'due_date' => '2026-01-10',
        'status' => Transaction::STATUS_PENDING,
        'midtrans_order_id' => 'HAKONE-INV-202601-0001',
    ]);

    Transaction::query()->create([
        'renter_id' => $renter->id,
        'unit_id' => $unit->id,
        'property_id' => $property->id,
        'invoice_number' => 'INV-202602-0001',
        'amount' => 1300000,
        'month' => 2,
        'year' => 2026,
        'due_date' => '2026-02-10',
        'status' => Transaction::STATUS_PENDING,
        'midtrans_order_id' => 'HAKONE-INV-202602-0001',
    ]);

    $this->actingAs($owner)
        ->get(route('owner.properties.transactions.index', [
            $property,
            'month' => 2,
            'year' => 2026,
            'due_date_from' => '2026-02-01',
            'due_date_to' => '2026-02-28',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('owner/transactions/index')
            ->where('filters.month', 2)
            ->where('filters.year', 2026)
            ->where('filters.due_date_from', '2026-02-01')
            ->where('filters.due_date_to', '2026-02-28')
            ->has('transactions', 1)
            ->where('transactions.0.invoice_number', 'INV-202602-0001')
        );
});

test('owner can open invoice export page', function () {
    $owner = User::query()->create([
        'name' => 'Owner Billing Export',
        'email' => 'owner-billing-export@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $renterUser = User::query()->create([
        'name' => 'Renter Billing Export',
        'email' => 'renter-billing-export@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_RENTER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Billing Export',
        'address' => 'Jl. Billing Export No. 1',
        'city' => 'Makassar',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $unit = Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Unit TE1',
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

    $transaction = Transaction::query()->create([
        'renter_id' => $renter->id,
        'unit_id' => $unit->id,
        'property_id' => $property->id,
        'invoice_number' => 'INV-202603-0001',
        'amount' => 1300000,
        'month' => 3,
        'year' => 2026,
        'due_date' => '2026-03-10',
        'status' => Transaction::STATUS_PENDING,
        'midtrans_order_id' => 'HAKONE-INV-202603-0001',
    ]);

    $this->actingAs($owner)
        ->get(route('owner.properties.transactions.export', [$property, $transaction]))
        ->assertOk()
        ->assertSee('INV-202603-0001')
        ->assertSee('Invoice Hakone');
});

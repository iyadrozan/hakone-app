<?php

use App\Models\Property;
use App\Models\Renter;
use App\Models\Transaction;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('renter can filter payment history by search and status', function () {
    $renterUser = User::query()->create([
        'name' => 'Shayna Payment Filter',
        'email' => 'shayna-payment-filter@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_RENTER,
    ]);

    $owner = User::query()->create([
        'name' => 'Owner Payment Filter',
        'email' => 'owner-payment-filter@hakone.test',
        'password' => bcrypt('password'),
        'role' => User::ROLE_OWNER,
    ]);

    $property = Property::query()->create([
        'owner_id' => $owner->id,
        'name' => 'Kos Pembayaran',
        'address' => 'Jl. Pembayaran No. 1',
        'city' => 'Makassar',
        'status' => Property::STATUS_ACTIVE,
    ]);

    $unit = Unit::query()->create([
        'property_id' => $property->id,
        'name' => 'Unit P1',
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
        'invoice_number' => 'INV-202604-2001',
        'amount' => 1200000,
        'month' => 4,
        'year' => 2026,
        'due_date' => today()->subDays(3),
        'status' => Transaction::STATUS_OVERDUE,
        'midtrans_order_id' => 'HAKONE-INV-202604-2001',
    ]);

    Transaction::query()->create([
        'renter_id' => $renter->id,
        'unit_id' => $unit->id,
        'property_id' => $property->id,
        'invoice_number' => 'INV-202604-2002',
        'amount' => 1200000,
        'month' => 5,
        'year' => 2026,
        'due_date' => today()->addDays(5),
        'paid_at' => now(),
        'status' => Transaction::STATUS_PAID,
        'payment_method' => 'bank_transfer',
        'midtrans_order_id' => 'HAKONE-INV-202604-2002',
    ]);

    $this->actingAs($renterUser)
        ->get(route('renter.payments.index', [
            'search' => '2001',
            'status' => Transaction::STATUS_OVERDUE,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('renter/payments/index')
            ->where('filters.search', '2001')
            ->where('filters.status', Transaction::STATUS_OVERDUE)
            ->has('transactions', 1)
            ->where('transactions.0.invoice_number', 'INV-202604-2001')
            ->where('transactions.0.status', Transaction::STATUS_OVERDUE)
        );
});

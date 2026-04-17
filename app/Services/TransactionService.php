<?php

namespace App\Services;

use App\Models\Renter;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function __construct(private readonly MidtransService $midtransService) {}

    /**
     * @return Collection<int, Transaction>
     */
    public function getByProperty(int $propertyId): Collection
    {
        $this->refreshOverdueStatusesForProperties([$propertyId]);

        return Transaction::query()
            ->where('property_id', $propertyId)
            ->with(['renter.user', 'unit', 'property'])
            ->latest()
            ->get();
    }

    /**
     * @return Collection<int, Transaction>
     */
    public function getByRenter(int $renterId): Collection
    {
        $this->refreshOverdueStatusesForRenter($renterId);

        return Transaction::query()
            ->where('renter_id', $renterId)
            ->with(['unit', 'property'])
            ->latest()
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInvoice(Renter $renter, array $data): Transaction
    {
        return DB::transaction(function () use ($renter, $data): Transaction {
            $invoiceNumber = Transaction::generateInvoiceNumber(
                month: (int) $data['month'],
                year: (int) $data['year'],
            );

            /** @var Transaction $transaction */
            $transaction = Transaction::query()->create([
                'renter_id' => $renter->id,
                'unit_id' => $renter->unit_id,
                'property_id' => $renter->property_id,
                'invoice_number' => $invoiceNumber,
                'amount' => (int) $data['amount'],
                'month' => (int) $data['month'],
                'year' => (int) $data['year'],
                'due_date' => $data['due_date'],
                'status' => Transaction::STATUS_PENDING,
                'midtrans_order_id' => 'HAKONE-'.$invoiceNumber,
                'notes' => $data['notes'] ?? null,
            ]);

            return $transaction->load(['renter.user', 'unit', 'property']);
        });
    }

    public function getSnapToken(Transaction $transaction): string
    {
        if ($transaction->isPending() && filled($transaction->midtrans_snap_token)) {
            return (string) $transaction->midtrans_snap_token;
        }

        return $this->midtransService->createSnapToken($transaction);
    }

    public function syncStatus(Transaction $transaction): Transaction
    {
        return $this->midtransService->syncTransactionStatus($transaction);
    }

    /**
     * @param  array<int, int>  $propertyIds
     */
    public function refreshOverdueStatusesForProperties(array $propertyIds): void
    {
        if ($propertyIds === []) {
            return;
        }

        Transaction::query()
            ->whereIn('property_id', $propertyIds)
            ->where('status', Transaction::STATUS_PENDING)
            ->whereDate('due_date', '<', today())
            ->update([
                'status' => Transaction::STATUS_OVERDUE,
            ]);
    }

    public function refreshOverdueStatusesForRenter(int $renterId): void
    {
        Transaction::query()
            ->where('renter_id', $renterId)
            ->where('status', Transaction::STATUS_PENDING)
            ->whereDate('due_date', '<', today())
            ->update([
                'status' => Transaction::STATUS_OVERDUE,
            ]);
    }
}

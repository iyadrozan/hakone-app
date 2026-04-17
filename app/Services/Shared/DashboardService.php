<?php

namespace App\Services\Shared;

use App\Models\Property;
use App\Models\Renter;
use App\Models\Transaction;
use App\Models\Unit;
use App\Services\TransactionService;

class DashboardService
{
    public function __construct(private readonly TransactionService $transactionService) {}

    /**
     * @return array<string, mixed>
     */
    public function getOwnerOverview(int $ownerId): array
    {
        $propertyIds = Property::query()
            ->where('owner_id', $ownerId)
            ->pluck('id');

        if ($propertyIds->isNotEmpty()) {
            $this->transactionService->refreshOverdueStatusesForProperties($propertyIds->all());
        }

        $attentionTransactions = Transaction::query()
            ->whereIn('property_id', $propertyIds)
            ->whereIn('status', [Transaction::STATUS_PENDING, Transaction::STATUS_OVERDUE])
            ->with(['property', 'unit', 'renter.user'])
            ->orderByDesc('due_date')
            ->limit(5)
            ->get()
            ->map(fn (Transaction $transaction): array => [
                'id' => $transaction->id,
                'invoice_number' => $transaction->invoice_number,
                'amount_formatted' => $transaction->amount_formatted,
                'due_date' => $transaction->due_date?->toDateString(),
                'status' => $transaction->status,
                'property' => $transaction->property !== null ? [
                    'id' => $transaction->property->id,
                    'name' => $transaction->property->name,
                ] : null,
                'unit' => $transaction->unit !== null ? [
                    'id' => $transaction->unit->id,
                    'name' => $transaction->unit->name,
                ] : null,
                'renter' => $transaction->renter !== null ? [
                    'id' => $transaction->renter->id,
                    'name' => $transaction->renter->user?->name,
                ] : null,
            ])
            ->values()
            ->all();

        $overdueTransactionCollection = Transaction::query()
            ->whereIn('property_id', $propertyIds)
            ->where('status', Transaction::STATUS_OVERDUE)
            ->with(['property', 'unit', 'renter.user'])
            ->orderBy('due_date')
            ->get();

        $overdueRenters = $overdueTransactionCollection
            ->filter(fn (Transaction $transaction): bool => $transaction->renter !== null && $transaction->property !== null)
            ->groupBy('renter_id')
            ->map(function ($transactions): array {
                /** @var Transaction $firstTransaction */
                $firstTransaction = $transactions->first();

                return [
                    'id' => $firstTransaction->renter->id,
                    'name' => $firstTransaction->renter->user?->name,
                    'property' => [
                        'id' => $firstTransaction->property->id,
                        'name' => $firstTransaction->property->name,
                    ],
                    'unit' => $firstTransaction->unit !== null ? [
                        'id' => $firstTransaction->unit->id,
                        'name' => $firstTransaction->unit->name,
                    ] : null,
                    'overdue_invoices_count' => $transactions->count(),
                    'oldest_due_date' => $transactions
                        ->pluck('due_date')
                        ->filter()
                        ->sort()
                        ->first()?->toDateString(),
                ];
            })
            ->sortBy('oldest_due_date')
            ->values();

        return [
            'stats' => [
                'total_properties' => $propertyIds->count(),
                'total_units' => Unit::query()->whereIn('property_id', $propertyIds)->count(),
                'occupied_units' => Unit::query()->whereIn('property_id', $propertyIds)->where('status', Unit::STATUS_OCCUPIED)->count(),
                'available_units' => Unit::query()->whereIn('property_id', $propertyIds)->where('status', Unit::STATUS_AVAILABLE)->count(),
                'active_renters' => Renter::query()->whereIn('property_id', $propertyIds)->where('is_active', true)->count(),
                'overdue_invoices' => $overdueTransactionCollection->count(),
                'overdue_renters' => $overdueRenters->count(),
            ],
            'attention_transactions' => $attentionTransactions,
            'overdue_renters' => $overdueRenters->take(5)->all(),
            'properties' => Property::query()
                ->whereIn('id', $propertyIds)
                ->orderBy('name')
                ->get(['id', 'name', 'city', 'status'])
                ->map(fn (Property $property): array => [
                    'id' => $property->id,
                    'name' => $property->name,
                    'city' => $property->city,
                    'status' => $property->status,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getRenterOverview(int $userId): array
    {
        /** @var Renter|null $renter */
        $renter = Renter::query()
            ->where('user_id', $userId)
            ->with(['unit', 'property'])
            ->orderByDesc('is_active')
            ->latest('id')
            ->first();

        if ($renter === null) {
            return [
                'summary' => [
                    'pending_count' => 0,
                    'paid_count' => 0,
                    'overdue_count' => 0,
                ],
                'active_renter' => null,
                'next_due_transaction' => null,
                'recent_transactions' => [],
                'payment_history' => [],
            ];
        }

        $this->transactionService->refreshOverdueStatusesForRenter($renter->id);

        $transactions = $this->transactionService->getByRenter($renter->id);

        return [
            'summary' => [
                'pending_count' => $transactions->where('status', Transaction::STATUS_PENDING)->count(),
                'paid_count' => $transactions->where('status', Transaction::STATUS_PAID)->count(),
                'overdue_count' => $transactions->where('status', Transaction::STATUS_OVERDUE)->count(),
            ],
            'active_renter' => $renter->is_active ? [
                'id' => $renter->id,
                'start_date' => $renter->start_date?->toDateString(),
                'end_date' => $renter->end_date?->toDateString(),
                'unit' => $renter->unit !== null ? [
                    'id' => $renter->unit->id,
                    'name' => $renter->unit->name,
                    'price_formatted' => $renter->unit->price_formatted,
                ] : null,
                'property' => $renter->property !== null ? [
                    'id' => $renter->property->id,
                    'name' => $renter->property->name,
                    'city' => $renter->property->city,
                ] : null,
            ] : null,
            'next_due_transaction' => $this->transformTransactionCard(
                $transactions
                    ->filter(fn (Transaction $transaction): bool => in_array($transaction->status, [Transaction::STATUS_PENDING, Transaction::STATUS_OVERDUE], true))
                    ->sortBy('due_date')
                    ->first()
            ),
            'recent_transactions' => $transactions
                ->take(5)
                ->map(fn (Transaction $transaction): array => $this->transformTransactionCard($transaction))
                ->values()
                ->all(),
            'payment_history' => $transactions
                ->where('status', Transaction::STATUS_PAID)
                ->take(5)
                ->map(fn (Transaction $transaction): array => $this->transformTransactionCard($transaction))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function transformTransactionCard(?Transaction $transaction): ?array
    {
        if ($transaction === null) {
            return null;
        }

        return [
            'id' => $transaction->id,
            'invoice_number' => $transaction->invoice_number,
            'amount_formatted' => $transaction->amount_formatted,
            'due_date' => $transaction->due_date?->toDateString(),
            'paid_at' => $transaction->paid_at?->toDateTimeString(),
            'payment_method' => $transaction->payment_method,
            'status' => $transaction->status,
            'month' => $transaction->month,
            'year' => $transaction->year,
            'unit' => $transaction->unit !== null ? [
                'id' => $transaction->unit->id,
                'name' => $transaction->unit->name,
            ] : null,
            'property' => $transaction->property !== null ? [
                'id' => $transaction->property->id,
                'name' => $transaction->property->name,
            ] : null,
        ];
    }
}

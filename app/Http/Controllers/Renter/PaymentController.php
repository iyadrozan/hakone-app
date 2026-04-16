<?php

namespace App\Http\Controllers\Renter;

use App\Http\Controllers\Controller;
use App\Models\Renter;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly TransactionService $transactionService) {}

    public function index(): Response
    {
        $renter = $this->resolveAuthenticatedRenter();

        return Inertia::render('renter/payments/index', [
            'transactions' => $this->transactionService->getByRenter($renter->id)
                ->map(fn (Transaction $transaction): array => $this->transformTransaction($transaction))
                ->values()
                ->all(),
        ]);
    }

    public function show(Transaction $transaction): Response
    {
        $renter = $this->resolveAuthenticatedRenter();
        $this->ensureTransactionOwnership($transaction, $renter);

        return Inertia::render('renter/payments/show', [
            'transaction' => $this->transformTransaction($transaction->loadMissing(['unit', 'property'])),
            'snapToken' => $transaction->isPending() || $transaction->isOverdue()
                ? $this->transactionService->getSnapToken($transaction)
                : null,
        ]);
    }

    public function getSnapToken(Transaction $transaction): JsonResponse
    {
        $renter = $this->resolveAuthenticatedRenter();
        $this->ensureTransactionOwnership($transaction, $renter);

        return response()->json([
            'token' => $this->transactionService->getSnapToken($transaction),
        ]);
    }

    public function syncStatus(Transaction $transaction): JsonResponse
    {
        $renter = $this->resolveAuthenticatedRenter();
        $this->ensureTransactionOwnership($transaction, $renter);

        $transaction = $this->transactionService->syncStatus($transaction);

        return response()->json([
            'transaction' => $this->transformTransaction($transaction->loadMissing(['unit', 'property'])),
        ]);
    }

    private function resolveAuthenticatedRenter(): Renter
    {
        /** @var Renter $renter */
        $renter = Renter::query()
            ->where('user_id', auth()->id())
            ->orderByDesc('is_active')
            ->latest('id')
            ->firstOrFail();

        return $renter;
    }

    private function ensureTransactionOwnership(Transaction $transaction, Renter $renter): void
    {
        abort_if($transaction->renter_id !== $renter->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function transformTransaction(Transaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'invoice_number' => $transaction->invoice_number,
            'amount' => $transaction->amount,
            'amount_formatted' => $transaction->amount_formatted,
            'month' => $transaction->month,
            'year' => $transaction->year,
            'due_date' => $transaction->due_date?->toDateString(),
            'paid_at' => $transaction->paid_at?->toDateTimeString(),
            'status' => $transaction->status,
            'payment_method' => $transaction->payment_method,
            'notes' => $transaction->notes,
            'midtrans_order_id' => $transaction->midtrans_order_id,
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

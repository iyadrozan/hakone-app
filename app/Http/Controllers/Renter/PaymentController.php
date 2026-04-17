<?php

namespace App\Http\Controllers\Renter;

use App\Http\Controllers\Controller;
use App\Models\Renter;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly TransactionService $transactionService) {}

    public function index(Request $request): Response
    {
        $renter = $this->resolveAuthenticatedRenter();

        $search = $request->string('search')->trim()->value() ?: null;
        $status = $request->string('status')->trim()->value() ?: null;

        $transactions = $this->transactionService->getByRenter($renter->id)
            ->filter(function (Transaction $transaction) use ($search, $status): bool {
                if ($status !== null && $transaction->status !== $status) {
                    return false;
                }

                if ($search === null) {
                    return true;
                }

                $keyword = mb_strtolower($search);
                $haystacks = [
                    $transaction->invoice_number,
                    $transaction->property?->name,
                    $transaction->unit?->name,
                    $transaction->payment_method,
                ];

                foreach ($haystacks as $haystack) {
                    if (is_string($haystack) && str_contains(mb_strtolower($haystack), $keyword)) {
                        return true;
                    }
                }

                return false;
            });

        return Inertia::render('renter/payments/index', [
            'transactions' => $transactions
                ->map(fn (Transaction $transaction): array => $this->transformTransaction($transaction))
                ->values()
                ->all(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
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

<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Renter;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactionService) {}

    public function index(Property $property, Request $request): Response
    {
        $this->ensurePropertyOwnership($property);

        $validated = $request->validate([
            'status' => ['nullable', 'in:pending,paid,overdue,cancelled'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'digits:4'],
            'due_date_from' => ['nullable', 'date'],
            'due_date_to' => ['nullable', 'date', 'after_or_equal:due_date_from'],
        ]);

        $statusFilter = $validated['status'] ?? null;
        $monthFilter = isset($validated['month']) ? (int) $validated['month'] : null;
        $yearFilter = isset($validated['year']) ? (int) $validated['year'] : null;
        $dueDateFrom = $validated['due_date_from'] ?? null;
        $dueDateTo = $validated['due_date_to'] ?? null;

        $transactions = $this->transactionService->getByProperty($property->id);

        $filteredTransactions = $transactions
            ->when($statusFilter !== null, fn ($items) => $items->where('status', $statusFilter))
            ->when($monthFilter !== null, fn ($items) => $items->where('month', $monthFilter))
            ->when($yearFilter !== null, fn ($items) => $items->where('year', $yearFilter))
            ->when($dueDateFrom !== null, fn ($items) => $items->filter(fn (Transaction $transaction): bool => $transaction->due_date?->toDateString() >= $dueDateFrom))
            ->when($dueDateTo !== null, fn ($items) => $items->filter(fn (Transaction $transaction): bool => $transaction->due_date?->toDateString() <= $dueDateTo))
            ->values();

        return Inertia::render('owner/transactions/index', [
            'property' => [
                'id' => $property->id,
                'name' => $property->name,
            ],
            'summary' => [
                'pending' => $transactions->where('status', Transaction::STATUS_PENDING)->count(),
                'paid' => $transactions->where('status', Transaction::STATUS_PAID)->count(),
                'overdue' => $transactions->where('status', Transaction::STATUS_OVERDUE)->count(),
                'cancelled' => $transactions->where('status', Transaction::STATUS_CANCELLED)->count(),
            ],
            'filters' => [
                'status' => $statusFilter,
                'month' => $monthFilter,
                'year' => $yearFilter,
                'due_date_from' => $dueDateFrom,
                'due_date_to' => $dueDateTo,
            ],
            'availableYears' => $transactions
                ->pluck('year')
                ->push((int) now()->year)
                ->unique()
                ->sort()
                ->values()
                ->all(),
            'transactions' => $filteredTransactions
                ->map(fn (Transaction $transaction): array => $this->transformTransaction($transaction))
                ->values()
                ->all(),
        ]);
    }

    public function create(Property $property, Request $request): Response
    {
        $this->ensurePropertyOwnership($property);

        $selectedRenterId = $request->integer('renter_id');

        return Inertia::render('owner/transactions/create', [
            'property' => [
                'id' => $property->id,
                'name' => $property->name,
            ],
            'renters' => Renter::query()
                ->where('property_id', $property->id)
                ->where('is_active', true)
                ->with(['user', 'unit'])
                ->get()
                ->map(fn (Renter $renter): array => [
                    'id' => $renter->id,
                    'name' => $renter->user?->name,
                    'email' => $renter->user?->email,
                    'unit' => $renter->unit !== null ? [
                        'id' => $renter->unit->id,
                        'name' => $renter->unit->name,
                        'type' => $renter->unit->type,
                        'price' => $renter->unit->price,
                        'price_formatted' => $renter->unit->price_formatted,
                    ] : null,
                ])
                ->values()
                ->all(),
            'selectedRenterId' => $selectedRenterId > 0 ? $selectedRenterId : null,
        ]);
    }

    public function store(Property $property, Request $request): RedirectResponse
    {
        $this->ensurePropertyOwnership($property);

        $validated = $request->validate([
            'renter_id' => ['required', 'integer', 'exists:renters,id'],
            'amount' => ['required', 'integer', 'min:0'],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'digits:4'],
            'due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        /** @var Renter $renter */
        $renter = Renter::query()
            ->where('property_id', $property->id)
            ->findOrFail($validated['renter_id']);

        $transaction = $this->transactionService->createInvoice($renter, $validated);

        return redirect()
            ->route('owner.properties.transactions.show', [$property, $transaction])
            ->with('success', 'Tagihan berhasil dibuat');
    }

    public function show(Property $property, Transaction $transaction): Response
    {
        $this->ensurePropertyOwnership($property);
        abort_if($transaction->property_id !== $property->id, 404);

        return Inertia::render('owner/transactions/show', [
            'property' => [
                'id' => $property->id,
                'name' => $property->name,
            ],
            'transaction' => $this->transformTransaction($transaction->loadMissing(['property', 'unit', 'renter.user'])),
        ]);
    }

    public function export(Property $property, Transaction $transaction): View
    {
        $this->ensurePropertyOwnership($property);
        abort_if($transaction->property_id !== $property->id, 404);

        return view('owner.transactions.export', [
            'property' => $property,
            'transaction' => $transaction->loadMissing(['property', 'unit', 'renter.user']),
        ]);
    }

    private function ensurePropertyOwnership(Property $property): void
    {
        abort_if($property->owner_id !== auth()->id(), 404);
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
            'midtrans_order_id' => $transaction->midtrans_order_id,
            'midtrans_transaction_id' => $transaction->midtrans_transaction_id,
            'notes' => $transaction->notes,
            'renter' => $transaction->renter !== null ? [
                'id' => $transaction->renter->id,
                'name' => $transaction->renter->user?->name,
                'email' => $transaction->renter->user?->email,
                'phone' => $transaction->renter->user?->phone,
            ] : null,
            'unit' => $transaction->unit !== null ? [
                'id' => $transaction->unit->id,
                'name' => $transaction->unit->name,
                'type' => $transaction->unit->type,
            ] : null,
            'property' => $transaction->property !== null ? [
                'id' => $transaction->property->id,
                'name' => $transaction->property->name,
            ] : null,
        ];
    }
}

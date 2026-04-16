<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Renter;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactionService) {}

    public function index(Property $property): Response
    {
        $this->ensurePropertyOwnership($property);

        return Inertia::render('owner/transactions/index', [
            'property' => [
                'id' => $property->id,
                'name' => $property->name,
            ],
            'transactions' => $this->transactionService->getByProperty($property->id)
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

        $this->transactionService->createInvoice($renter, $validated);

        return redirect()
            ->route('owner.properties.transactions.index', $property)
            ->with('success', 'Tagihan berhasil dibuat');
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
            'notes' => $transaction->notes,
            'renter' => $transaction->renter !== null ? [
                'id' => $transaction->renter->id,
                'name' => $transaction->renter->user?->name,
                'email' => $transaction->renter->user?->email,
            ] : null,
            'unit' => $transaction->unit !== null ? [
                'id' => $transaction->unit->id,
                'name' => $transaction->unit->name,
            ] : null,
        ];
    }
}

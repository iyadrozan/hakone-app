<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Computed;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'renter_id',
    'unit_id',
    'property_id',
    'invoice_number',
    'amount',
    'month',
    'year',
    'due_date',
    'paid_at',
    'status',
    'payment_method',
    'midtrans_order_id',
    'midtrans_transaction_id',
    'midtrans_snap_token',
    'notes',
])]
class Transaction extends Model
{
    public const string STATUS_PENDING = 'pending';

    public const string STATUS_PAID = 'paid';

    public const string STATUS_OVERDUE = 'overdue';

    public const string STATUS_CANCELLED = 'cancelled';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'paid_at' => 'datetime',
            'amount' => 'integer',
            'status' => 'string',
        ];
    }

    public function renter(): BelongsTo
    {
        return $this->belongsTo(Renter::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', self::STATUS_PENDING);
    }

    public function scopePaid(Builder $query): void
    {
        $query->where('status', self::STATUS_PAID);
    }

    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', self::STATUS_OVERDUE);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_OVERDUE;
    }

    #[Computed]
    public function amountFormatted(): string
    {
        return 'Rp '.number_format((int) $this->amount, 0, ',', '.');
    }

    public function getAmountFormattedAttribute(): string
    {
        return $this->amountFormatted();
    }

    public static function generateInvoiceNumber(?int $month = null, ?int $year = null): string
    {
        $month ??= (int) now()->format('m');
        $year ??= (int) now()->format('Y');

        $prefix = sprintf('INV-%04d%02d-', $year, $month);

        $lastInvoice = static::where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->first();

        if (! $lastInvoice) {
            return $prefix.'0001';
        }

        $lastNumber = (int) substr($lastInvoice->invoice_number, -4);

        return $prefix.str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
    }
}

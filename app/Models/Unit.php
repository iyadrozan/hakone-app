<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Computed;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'property_id',
    'name',
    'description',
    'price',
    'status',
    'floor',
    'facilities',
])]
class Unit extends Model
{
    public const string STATUS_AVAILABLE = 'available';

    public const string STATUS_OCCUPIED = 'occupied';

    public const string STATUS_MAINTENANCE = 'maintenance';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => 'string',
            'facilities' => 'array',
            'price' => 'integer',
            'floor' => 'integer',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function renter(): HasOne
    {
        return $this->hasOne(Renter::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', self::STATUS_AVAILABLE);
    }

    public function scopeOccupied(Builder $query): void
    {
        $query->where('status', self::STATUS_OCCUPIED);
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    public function isOccupied(): bool
    {
        return $this->status === self::STATUS_OCCUPIED;
    }

    #[Computed]
    public function priceFormatted(): string
    {
        return 'Rp '.number_format((int) $this->price, 0, ',', '.');
    }

    public function getPriceFormattedAttribute(): string
    {
        return $this->priceFormatted();
    }
}

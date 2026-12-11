<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $validated_by
 * @property string $code
 * @property string $event_name
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property Carbon $setup_date
 * @property Carbon $teardown_date
 * @property string $location_address
 * @property int $total_price
 * @property OrderStatus $status
 * @property string|null $rejection_reason
 * @property Carbon $expires_at
 * @property Carbon|null $validated_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id',
    'validated_by',
    'code',
    'event_name',
    'start_date',
    'end_date',
    'setup_date',
    'teardown_date',
    'location_address',
    'total_price',
    'status',
    'rejection_reason',
    'expires_at',
    'validated_at',
])]
class Order extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'setup_date' => 'date',
            'teardown_date' => 'date',
            'total_price' => 'integer',
            'status' => OrderStatus::class,
            'expires_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<StockLock, $this>
     */
    public function stockLocks(): HasMany
    {
        return $this->hasMany(StockLock::class);
    }

    /**
     * @return HasOne<Payment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * @return HasOne<Invoice, $this>
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * @return HasOne<DeliveryNote, $this>
     */
    public function deliveryNote(): HasOne
    {
        return $this->hasOne(DeliveryNote::class);
    }
}

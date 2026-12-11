<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $logistics_crew_id
 * @property string $note_number
 * @property Carbon $setup_date
 * @property Carbon $teardown_date
 * @property string $destination_address
 * @property string|null $file_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'order_id',
    'logistics_crew_id',
    'note_number',
    'setup_date',
    'teardown_date',
    'destination_address',
    'file_path',
])]
class DeliveryNote extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'setup_date' => 'date',
            'teardown_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<LogisticsCrew, $this>
     */
    public function logisticsCrew(): BelongsTo
    {
        return $this->belongsTo(LogisticsCrew::class);
    }
}

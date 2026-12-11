<?php

namespace App\Models;

use App\Enums\ReportFormat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $created_by
 * @property Carbon $period_start
 * @property Carbon $period_end
 * @property int $total_revenue
 * @property int $transaction_count
 * @property ReportFormat $format
 * @property string $file_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'created_by',
    'period_start',
    'period_end',
    'total_revenue',
    'transaction_count',
    'format',
    'file_path',
])]
class FinancialReport extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'total_revenue' => 'integer',
            'transaction_count' => 'integer',
            'format' => ReportFormat::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

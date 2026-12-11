<?php

namespace App\Services\Document;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Temporary sequential document numbering contract for W1 checkout (FR-07).
 *
 * @todo Replace or merge with W2's full DocumentNumberService implementation (FR-19)
 *       once W2 merges into dev.
 */
class DocumentNumberService
{
    private const BUSINESS_TIMEZONE = 'Asia/Jakarta';

    /**
     * Generate a unique daily sequential order code in WIB: MSB-YYMMDD-NNN (FR-19).
     */
    public function generateOrderCode(?CarbonInterface $now = null): string
    {
        $timestamp = $now !== null
            ? CarbonImmutable::instance($now)->setTimezone(self::BUSINESS_TIMEZONE)
            : CarbonImmutable::now(self::BUSINESS_TIMEZONE);

        $prefix = 'MSB-'.$timestamp->format('ymd').'-';

        return DB::transaction(function () use ($prefix): string {
            /** @var string|null $latestCode */
            $latestCode = Order::query()
                ->where('code', 'like', $prefix.'%')
                ->orderByDesc('code')
                ->lockForUpdate()
                ->value('code');

            $nextSequence = 1;

            if ($latestCode !== null) {
                $suffix = substr($latestCode, strlen($prefix));
                $nextSequence = ((int) $suffix) + 1;
            }

            return $prefix.str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
        });
    }
}

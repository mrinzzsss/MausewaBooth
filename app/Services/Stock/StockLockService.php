<?php

namespace App\Services\Stock;

use App\Models\Item;
use App\Models\StockLock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Temporary read-only availability contract for W1 checkout (FR-07).
 *
 * @todo Replace or merge with W2's full StockLockService implementation (FR-06, FR-14, NFR-07)
 *       once W2 merges into dev. This class intentionally never writes to stock_locks (BR-02).
 */
class StockLockService
{
    private const BUSINESS_TIMEZONE = 'Asia/Jakarta';

    /**
     * Calculate the minimum available stock for an item across every date in [setupDate, teardownDate] (WIB).
     *
     * @throws InvalidArgumentException
     */
    public function getAvailableStock(
        Item $item,
        CarbonInterface|string $setupDate,
        CarbonInterface|string $teardownDate,
    ): int {
        $start = $this->toBusinessDate($setupDate);
        $end = $this->toBusinessDate($teardownDate);

        if ($end->lt($start)) {
            throw new InvalidArgumentException('Teardown date cannot be earlier than setup date.');
        }

        /** @var int|string|null $maxLocked */
        $maxLocked = StockLock::query()
            ->where('item_id', $item->id)
            ->whereBetween('lock_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('SUM(locked_qty) as total_locked')
            ->groupBy('lock_date')
            ->orderByDesc('total_locked')
            ->value('total_locked');

        $lockedQty = $maxLocked !== null ? (int) $maxLocked : 0;

        return max(0, (int) $item->total_stock - $lockedQty);
    }

    /**
     * Determine whether the requested quantity is available on every date in [setupDate, teardownDate] (WIB).
     */
    public function isAvailable(
        Item $item,
        int $qty,
        CarbonInterface|string $setupDate,
        CarbonInterface|string $teardownDate,
    ): bool {
        if ($qty < 1) {
            return false;
        }

        return $this->getAvailableStock($item, $setupDate, $teardownDate) >= $qty;
    }

    private function toBusinessDate(CarbonInterface|string $date): CarbonImmutable
    {
        if ($date instanceof CarbonInterface) {
            return CarbonImmutable::instance($date)
                ->setTimezone(self::BUSINESS_TIMEZONE)
                ->startOfDay();
        }

        return CarbonImmutable::parse($date, self::BUSINESS_TIMEZONE)->startOfDay();
    }
}

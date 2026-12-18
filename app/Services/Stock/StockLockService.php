<?php

namespace App\Services\Stock;

use App\Exceptions\InsufficientStockException;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockLock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Centralizes all stock availability calculations and atomic stock_locks writes (FR-06, FR-14, NFR-07).
 *
 * No other service, controller, or model may write to `stock_locks`.
 * Stock is locked across [setup_date, teardown_date] in Asia/Jakarta (WIB) only upon order approval (BR-02).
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
            ->whereDate('lock_date', '>=', $start->toDateString())
            ->whereDate('lock_date', '<=', $end->toDateString())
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

    /**
     * Atomically lock stock for all items in an order across [setup_date, teardown_date] (FR-14, NFR-07).
     *
     * Locks `items` rows sorted by `id` using `lockForUpdate()` to prevent deadlocks and race conditions,
     * recomputes remaining stock per date, and inserts `stock_locks` rows.
     *
     * @throws InsufficientStockException
     */
    public function lockForOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order->loadMissing('items');

            /** @var array<int, int> $itemIds */
            $itemIds = $order->items
                ->pluck('item_id')
                ->unique()
                ->sort()
                ->values()
                ->all();

            if ($itemIds === []) {
                return;
            }

            // Lock items sorted by id to prevent deadlocks across concurrent approvals (NFR-07).
            $lockedItems = Item::query()
                ->whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $setupDate = $this->toBusinessDate($order->setup_date);
            $teardownDate = $this->toBusinessDate($order->teardown_date);

            /** @var OrderItem $orderItem */
            foreach ($order->items as $orderItem) {
                /** @var Item|null $item */
                $item = $lockedItems->get($orderItem->item_id);

                if ($item === null) {
                    throw new InsufficientStockException($orderItem->item_name, 0);
                }

                $available = $this->getAvailableStock($item, $setupDate, $teardownDate);

                if ($available < $orderItem->qty) {
                    throw new InsufficientStockException($item->name, $available);
                }
            }

            $now = CarbonImmutable::now(self::BUSINESS_TIMEZONE);
            $rows = [];

            /** @var OrderItem $orderItem */
            foreach ($order->items as $orderItem) {
                for ($date = $setupDate; $date->lte($teardownDate); $date = $date->addDay()) {
                    $rows[] = [
                        'item_id' => $orderItem->item_id,
                        'order_id' => $order->id,
                        'lock_date' => $date->toDateString(),
                        'locked_qty' => $orderItem->qty,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($rows !== []) {
                StockLock::query()->insert($rows);
            }
        });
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

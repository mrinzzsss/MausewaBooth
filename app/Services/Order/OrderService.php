<?php

namespace App\Services\Order;

use App\Models\Item;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Owns order pricing calculation and order item snapshot construction (FR-08, BR-03, NFR-09, NFR-10).
 */
class OrderService
{
    private const BUSINESS_TIMEZONE = 'Asia/Jakarta';

    /**
     * Calculate inclusive rental days from start_date to end_date in WIB (BR-03, NFR-09).
     * Setup and teardown dates are intentionally excluded from pricing.
     *
     * @throws InvalidArgumentException
     */
    public function calculateRentalDays(
        CarbonInterface|string $startDate,
        CarbonInterface|string $endDate,
    ): int {
        $start = $this->toBusinessDate($startDate);
        $end = $this->toBusinessDate($endDate);

        if ($end->lt($start)) {
            throw new InvalidArgumentException('End date cannot be earlier than start date.');
        }

        return (int) $start->diffInDays($end) + 1;
    }

    /**
     * Check whether dates satisfy setup_date <= start_date <= end_date <= teardown_date in WIB.
     */
    public function isValidDateSequence(
        CarbonInterface|string $setupDate,
        CarbonInterface|string $startDate,
        CarbonInterface|string $endDate,
        CarbonInterface|string $teardownDate,
    ): bool {
        $setup = $this->toBusinessDate($setupDate);
        $start = $this->toBusinessDate($startDate);
        $end = $this->toBusinessDate($endDate);
        $teardown = $this->toBusinessDate($teardownDate);

        return $setup->lte($start)
            && $start->lte($end)
            && $end->lte($teardown);
    }

    /**
     * Calculate exact integer rupiah subtotal for a single line item (FR-08, NFR-09).
     *
     * @throws InvalidArgumentException
     */
    public function calculateSubtotal(int $unitPrice, int $qty, int $rentalDays): int
    {
        if ($unitPrice < 0) {
            throw new InvalidArgumentException('Unit price cannot be negative.');
        }

        if ($qty < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        if ($rentalDays < 1) {
            throw new InvalidArgumentException('Rental days must be at least 1.');
        }

        return $unitPrice * $qty * $rentalDays;
    }

    /**
     * Calculate full order pricing and build order_items snapshots (FR-08, NFR-10).
     * Duplicate items are merged by summing their quantities.
     *
     * @param  array<int, array{item: Item, qty: int}>  $lineItems
     * @return array{
     *     rental_days: int,
     *     items: list<array{
     *         item_id: int,
     *         item_name: string,
     *         qty: int,
     *         unit_price: int,
     *         rental_days: int,
     *         subtotal: int,
     *     }>,
     *     total_price: int,
     * }
     *
     * @throws InvalidArgumentException
     */
    public function calculatePricing(
        array $lineItems,
        CarbonInterface|string $startDate,
        CarbonInterface|string $endDate,
    ): array {
        if ($lineItems === []) {
            throw new InvalidArgumentException('Order must contain at least one item.');
        }

        $rentalDays = $this->calculateRentalDays($startDate, $endDate);

        /** @var array<int, array{item: Item, qty: int}> $merged */
        $merged = [];

        foreach ($lineItems as $line) {
            $item = $line['item'];
            $qty = $line['qty'];

            if ($qty < 1) {
                throw new InvalidArgumentException('Item quantity must be at least 1.');
            }

            $itemId = $item->id;

            if (isset($merged[$itemId])) {
                $merged[$itemId]['qty'] += $qty;
            } else {
                $merged[$itemId] = [
                    'item' => $item,
                    'qty' => $qty,
                ];
            }
        }

        $orderItems = [];
        $totalPrice = 0;

        foreach ($merged as $entry) {
            $item = $entry['item'];
            $qty = $entry['qty'];
            $unitPrice = (int) $item->price_per_day;
            $subtotal = $this->calculateSubtotal($unitPrice, $qty, $rentalDays);

            $orderItems[] = [
                'item_id' => $item->id,
                'item_name' => $item->name,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'rental_days' => $rentalDays,
                'subtotal' => $subtotal,
            ];

            $totalPrice += $subtotal;
        }

        return [
            'rental_days' => $rentalDays,
            'items' => $orderItems,
            'total_price' => $totalPrice,
        ];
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

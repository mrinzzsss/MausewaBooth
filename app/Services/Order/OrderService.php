<?php

namespace App\Services\Order;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\Document\DocumentNumberService;
use App\Services\Stock\StockLockService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Owns order creation, pricing calculation, and order item snapshot construction
 * (FR-07, FR-08, BR-02, BR-03, BR-05, NFR-09, NFR-10).
 */
class OrderService
{
    private const BUSINESS_TIMEZONE = 'Asia/Jakarta';

    private readonly StockLockService $stockLockService;

    private readonly DocumentNumberService $documentNumberService;

    public function __construct(
        ?StockLockService $stockLockService = null,
        ?DocumentNumberService $documentNumberService = null,
    ) {
        $this->stockLockService = $stockLockService ?? new StockLockService;
        $this->documentNumberService = $documentNumberService ?? new DocumentNumberService;
    }

    /**
     * List orders belonging explicitly to the authenticated tenant (FR-10, NFR-11).
     *
     * @return Collection<int, Order>
     */
    public function listOrdersForTenant(User $tenant): Collection
    {
        return Order::query()
            ->where('user_id', $tenant->id)
            ->with(['items', 'payment', 'invoice'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * List active catalog items available for tenant checkout selection (FR-07).
     *
     * @return Collection<int, Item>
     */
    public function listActiveItemsForCheckout(): Collection
    {
        return Item::query()
            ->with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Create a new tenant order in pending_confirmation status without locking stock (FR-07, BR-02, BR-05).
     *
     * @param  array{
     *     event_name: string,
     *     setup_date: string,
     *     start_date: string,
     *     end_date: string,
     *     teardown_date: string,
     *     location_address: string,
     *     items: list<array{item_id: int, qty: int}>,
     * }  $data
     *
     * @throws ValidationException
     */
    public function createOrder(User $tenant, array $data): Order
    {
        if ($tenant->role !== Role::Tenant) {
            throw new InvalidArgumentException('Only tenant users can create rental orders.');
        }

        $now = CarbonImmutable::now(self::BUSINESS_TIMEZONE);
        $setupDate = $this->toBusinessDate($data['setup_date']);
        $startDate = $this->toBusinessDate($data['start_date']);
        $endDate = $this->toBusinessDate($data['end_date']);
        $teardownDate = $this->toBusinessDate($data['teardown_date']);

        if ($startDate->lt($now->startOfDay())) {
            throw ValidationException::withMessages([
                'start_date' => __('order.validation.start_date_not_past'),
            ]);
        }

        if (! $this->isValidDateSequence($setupDate, $startDate, $endDate, $teardownDate)) {
            throw ValidationException::withMessages([
                'setup_date' => __('order.validation.start_date_after_or_equal_setup'),
            ]);
        }

        $requestedItemIds = array_values(array_unique(array_map(
            static fn (array $entry): int => (int) $entry['item_id'],
            $data['items'],
        )));

        /** @var Collection<int, Item> $activeItems */
        $activeItems = Item::query()
            ->whereIn('id', $requestedItemIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $lineItems = [];

        foreach ($data['items'] as $entry) {
            $itemId = (int) $entry['item_id'];
            $item = $activeItems->get($itemId);

            if (! $item instanceof Item) {
                throw ValidationException::withMessages([
                    'items' => __('order.validation.item_not_found'),
                ]);
            }

            $lineItems[] = [
                'item' => $item,
                'qty' => (int) $entry['qty'],
            ];
        }

        $pricing = $this->calculatePricing($lineItems, $startDate, $endDate);

        // Verify availability across [setup_date, teardown_date] via StockLockService without locking stock (BR-02).
        foreach ($pricing['items'] as $pricedItem) {
            /** @var Item $item */
            $item = $activeItems->get($pricedItem['item_id']);
            $available = $this->stockLockService->getAvailableStock($item, $setupDate, $teardownDate);

            if ($available < $pricedItem['qty']) {
                throw ValidationException::withMessages([
                    'items' => __('order.validation.insufficient_stock', [
                        'item' => $item->name,
                        'available' => $available,
                    ]),
                ]);
            }
        }

        return DB::transaction(function () use ($tenant, $data, $setupDate, $startDate, $endDate, $teardownDate, $pricing, $now): Order {
            $code = $this->documentNumberService->generateOrderCode($now);

            $order = Order::query()->create([
                'user_id' => $tenant->id,
                'code' => $code,
                'event_name' => $data['event_name'],
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'setup_date' => $setupDate->toDateString(),
                'teardown_date' => $teardownDate->toDateString(),
                'location_address' => $data['location_address'],
                'total_price' => $pricing['total_price'],
                'status' => OrderStatus::PendingConfirmation,
                'expires_at' => $now->addHours(24),
            ]);

            $order->items()->createMany($pricing['items']);

            return $order->load('items');
        });
    }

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

<?php

namespace Tests\Unit\Order;

use App\Models\Item;
use App\Services\Order\OrderService;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class OrderPricingTest extends TestCase
{
    private OrderService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new OrderService;
    }

    public function test_calculates_inclusive_rental_days_in_wib(): void
    {
        $this->assertSame(1, $this->service->calculateRentalDays('2026-12-20', '2026-12-20'));
        $this->assertSame(3, $this->service->calculateRentalDays('2026-12-20', '2026-12-22'));
        $this->assertSame(4, $this->service->calculateRentalDays('2026-12-30', '2027-01-02'));
    }

    public function test_calculates_rental_days_across_wib_midnight_boundary(): void
    {
        // 2026-12-19 17:30 UTC is 2026-12-20 00:30 WIB; 2026-12-21 16:30 UTC is 2026-12-21 23:30 WIB.
        $startUtc = CarbonImmutable::parse('2026-12-19 17:30:00', 'UTC');
        $endUtc = CarbonImmutable::parse('2026-12-21 16:30:00', 'UTC');

        $this->assertSame(2, $this->service->calculateRentalDays($startUtc, $endUtc));
    }

    public function test_rejects_end_date_earlier_than_start_date(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateRentalDays('2026-12-22', '2026-12-20');
    }

    public function test_validates_setup_start_end_teardown_date_sequence(): void
    {
        $this->assertTrue($this->service->isValidDateSequence(
            '2026-12-19',
            '2026-12-20',
            '2026-12-22',
            '2026-12-23',
        ));

        $this->assertTrue($this->service->isValidDateSequence(
            '2026-12-20',
            '2026-12-20',
            '2026-12-20',
            '2026-12-20',
        ));

        // setup_date > start_date
        $this->assertFalse($this->service->isValidDateSequence(
            '2026-12-21',
            '2026-12-20',
            '2026-12-22',
            '2026-12-23',
        ));

        // end_date < start_date
        $this->assertFalse($this->service->isValidDateSequence(
            '2026-12-19',
            '2026-12-22',
            '2026-12-20',
            '2026-12-23',
        ));

        // teardown_date < end_date
        $this->assertFalse($this->service->isValidDateSequence(
            '2026-12-19',
            '2026-12-20',
            '2026-12-22',
            '2026-12-21',
        ));
    }

    public function test_calculates_exact_integer_subtotal_and_total_for_multiple_items(): void
    {
        $booth = new Item([
            'name' => 'Booth Kayu 2x2',
            'price_per_day' => 750_000,
        ]);
        $booth->id = 1;

        $backdrop = new Item([
            'name' => 'Backdrop Vinyl 3x2',
            'price_per_day' => 500_000,
        ]);
        $backdrop->id = 2;

        // Rental: 20-22 Dec = 3 days. Setup (19 Dec) and teardown (23 Dec) do not add cost (BR-03).
        $pricing = $this->service->calculatePricing(
            [
                ['item' => $booth, 'qty' => 2],
                ['item' => $backdrop, 'qty' => 1],
            ],
            '2026-12-20',
            '2026-12-22',
        );

        $this->assertSame(3, $pricing['rental_days']);
        $this->assertCount(2, $pricing['items']);

        $this->assertSame([
            'item_id' => 1,
            'item_name' => 'Booth Kayu 2x2',
            'qty' => 2,
            'unit_price' => 750_000,
            'rental_days' => 3,
            'subtotal' => 4_500_000,
        ], $pricing['items'][0]);

        $this->assertSame([
            'item_id' => 2,
            'item_name' => 'Backdrop Vinyl 3x2',
            'qty' => 1,
            'unit_price' => 500_000,
            'rental_days' => 3,
            'subtotal' => 1_500_000,
        ], $pricing['items'][1]);

        $this->assertIsInt($pricing['total_price']);
        $this->assertSame(6_000_000, $pricing['total_price']);
    }

    public function test_merges_duplicate_items_when_calculating_pricing(): void
    {
        $booth = new Item([
            'name' => 'Booth Portable',
            'price_per_day' => 400_000,
        ]);
        $booth->id = 10;

        $pricing = $this->service->calculatePricing(
            [
                ['item' => $booth, 'qty' => 1],
                ['item' => $booth, 'qty' => 2],
            ],
            '2026-12-20',
            '2026-12-21',
        );

        $this->assertCount(1, $pricing['items']);
        $this->assertSame(3, $pricing['items'][0]['qty']);
        $this->assertSame(2, $pricing['items'][0]['rental_days']);
        $this->assertSame(2_400_000, $pricing['items'][0]['subtotal']);
        $this->assertSame(2_400_000, $pricing['total_price']);
    }

    public function test_rejects_empty_items_or_non_positive_quantity(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculatePricing([], '2026-12-20', '2026-12-21');
    }

    public function test_rejects_invalid_subtotal_inputs(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateSubtotal(500_000, 0, 2);
    }
}

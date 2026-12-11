<?php

namespace Tests\Unit;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class MoneyAndTimeAccuracyTest extends TestCase
{
    public function test_rupiah_subtotal_uses_exact_integer_arithmetic_without_float(): void
    {
        $unitPrice = 950_000;
        $qty = 3;
        $rentalDays = 4;

        $subtotal = $unitPrice * $qty * $rentalDays;

        $this->assertIsInt($subtotal);
        $this->assertSame(11_400_000, $subtotal);

        // Large BIGINT rupiah values remain exact integers.
        $largeTotal = 2_500_000_000 + 750_000_000;
        $this->assertIsInt($largeTotal);
        $this->assertSame(3_250_000_000, $largeTotal);
    }

    public function test_wib_midnight_boundary_uses_asia_jakarta_date(): void
    {
        // 2026-12-11 17:30:00 UTC is already 2026-12-12 00:30:00 WIB (next business day).
        $utcTime = CarbonImmutable::parse('2026-12-11 17:30:00', 'UTC');
        $wibTime = $utcTime->setTimezone('Asia/Jakarta');

        $this->assertSame('2026-12-11', $utcTime->toDateString());
        $this->assertSame('2026-12-12', $wibTime->toDateString());

        // 24-hour confirmation deadline preserves exact WIB clock across midnight.
        $beforeMidnightWib = CarbonImmutable::parse('2026-12-11 23:45:00', 'Asia/Jakarta');
        $expiresAt = $beforeMidnightWib->addHours(24);

        $this->assertSame('2026-12-12 23:45:00', $expiresAt->format('Y-m-d H:i:s'));
        $this->assertSame('Asia/Jakarta', $expiresAt->timezoneName);
    }

    public function test_inclusive_rental_days_calculation_across_midnight_boundary(): void
    {
        $start = CarbonImmutable::parse('2026-12-20', 'Asia/Jakarta')->startOfDay();
        $endSameDay = CarbonImmutable::parse('2026-12-20', 'Asia/Jakarta')->startOfDay();
        $endThreeDays = CarbonImmutable::parse('2026-12-22', 'Asia/Jakarta')->startOfDay();

        $this->assertSame(1, (int) $start->diffInDays($endSameDay) + 1);
        $this->assertSame(3, (int) $start->diffInDays($endThreeDays) + 1);
    }
}

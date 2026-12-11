<?php

namespace Tests\Feature\Database;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\DeliveryNote;
use App\Models\FinancialReport;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\LogisticsCrew;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\StockLock;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_all_eleven_tables_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);

        $firstOrderCount = Order::count();
        $firstLockCount = StockLock::count();
        $firstReportCount = FinancialReport::count();

        $this->assertSame(1, User::where('role', Role::Admin)->count());
        $this->assertSame(2, User::where('role', Role::Tenant)->count());
        $this->assertGreaterThanOrEqual(3, Category::count());
        $this->assertGreaterThanOrEqual(7, Item::count());
        $this->assertGreaterThanOrEqual(3, LogisticsCrew::count());
        $this->assertSame(6, $firstOrderCount);
        $this->assertGreaterThanOrEqual(7, OrderItem::count());
        $this->assertSame(6, Payment::count());
        $this->assertGreaterThan(0, $firstLockCount);
        $this->assertSame(2, Invoice::count());
        $this->assertSame(2, DeliveryNote::count());
        $this->assertSame(2, $firstReportCount);

        // Re-running DatabaseSeeder must not create duplicate records
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($firstOrderCount, Order::count());
        $this->assertSame($firstLockCount, StockLock::count());
        $this->assertSame($firstReportCount, FinancialReport::count());
    }

    public function test_database_seeder_maintains_price_payment_and_stock_lock_invariants(): void
    {
        $this->seed(DatabaseSeeder::class);

        $orders = Order::with(['items', 'payment', 'stockLocks', 'invoice', 'deliveryNote'])->get();

        foreach ($orders as $order) {
            $this->assertNotEmpty($order->items);
            $this->assertSame($order->total_price, (int) $order->items->sum('subtotal'));

            $this->assertNotNull($order->payment);
            $this->assertSame($order->total_price, $order->payment->amount);

            $shouldHaveLocksAndDocs = in_array($order->status, [OrderStatus::Approved, OrderStatus::Completed], true);

            if ($shouldHaveLocksAndDocs) {
                $this->assertNotEmpty($order->stockLocks);
                $this->assertNotNull($order->invoice);
                $this->assertSame($order->total_price, $order->invoice->total_amount);
                $this->assertNotNull($order->deliveryNote);
                $this->assertSame(PaymentStatus::Valid, $order->payment->status);
            } else {
                $this->assertEmpty($order->stockLocks);
                $this->assertNull($order->invoice);
                $this->assertNull($order->deliveryNote);
            }
        }
    }

    public function test_demo_seeder_populates_multi_week_data_without_exceeding_physical_stock_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);

        $orderCountAfterFirstRun = Order::count();
        $lockCountAfterFirstRun = StockLock::count();

        $this->assertGreaterThanOrEqual(25, $orderCountAfterFirstRun);
        $this->assertGreaterThanOrEqual(5, User::where('role', Role::Tenant)->count());
        $this->assertGreaterThanOrEqual(5, FinancialReport::count());

        // Every item's locked_qty sum on any lock_date must never exceed total_stock
        $overbooked = StockLock::query()
            ->join('items', 'items.id', '=', 'stock_locks.item_id')
            ->select('stock_locks.item_id', 'stock_locks.lock_date', 'items.total_stock', DB::raw('SUM(stock_locks.locked_qty) as total_locked'))
            ->groupBy('stock_locks.item_id', 'stock_locks.lock_date', 'items.total_stock')
            ->havingRaw('SUM(stock_locks.locked_qty) > items.total_stock')
            ->get();

        $this->assertTrue($overbooked->isEmpty());

        // Re-running DemoSeeder must remain idempotent
        $this->seed(DemoSeeder::class);

        $this->assertSame($orderCountAfterFirstRun, Order::count());
        $this->assertSame($lockCountAfterFirstRun, StockLock::count());
    }
}

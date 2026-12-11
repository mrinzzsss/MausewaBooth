<?php

namespace Tests\Feature\Database;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReportFormat;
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
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoreSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_eleven_application_tables_exist(): void
    {
        $tables = [
            'users',
            'categories',
            'items',
            'orders',
            'order_items',
            'stock_locks',
            'payments',
            'invoices',
            'logistics_crews',
            'delivery_notes',
            'financial_reports',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }

        $this->assertTrue(Schema::hasColumns('users', ['id', 'name', 'email', 'phone', 'password', 'role']));
    }

    public function test_models_relations_and_casts_work_end_to_end(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $tenant = User::factory()->create(['phone' => '081234567890']);
        $admin = User::factory()->admin()->create(['phone' => '081299998888']);

        $category = Category::create(['name' => 'Booth']);
        $item = Item::create([
            'category_id' => $category->id,
            'name' => 'Booth Standar 2x2',
            'description' => 'Booth pameran ukuran 2x2 meter',
            'price_per_day' => 500000,
            'total_stock' => 5,
            'is_active' => true,
        ]);

        $order = Order::create([
            'user_id' => $tenant->id,
            'validated_by' => $admin->id,
            'code' => 'MSB-261211-001',
            'event_name' => 'Expo Kampus',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-21',
            'setup_date' => '2026-12-19',
            'teardown_date' => '2026-12-22',
            'location_address' => 'Gedung Serbaguna Kediri',
            'total_price' => 2000000,
            'status' => OrderStatus::Approved,
            'expires_at' => now()->addDay(),
            'validated_at' => now(),
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'qty' => 2,
            'unit_price' => 500000,
            'rental_days' => 2,
            'subtotal' => 2000000,
        ]);

        $stockLock = StockLock::create([
            'item_id' => $item->id,
            'order_id' => $order->id,
            'lock_date' => '2026-12-19',
            'locked_qty' => 2,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $tenant->id,
            'amount' => 2000000,
            'sender_name' => 'Budi Santoso',
            'sender_bank' => 'BCA',
            'transferred_at' => '2026-12-11',
            'proof_path' => 'private/proofs/proof-1.jpg',
            'status' => PaymentStatus::Valid,
        ]);

        $invoice = Invoice::create([
            'order_id' => $order->id,
            'invoice_number' => 'INV-261211-001',
            'issued_date' => '2026-12-11',
            'total_amount' => 2000000,
            'file_path' => null,
        ]);

        $crew = LogisticsCrew::create([
            'name' => 'Tim Logistik A',
            'phone' => '081311112222',
        ]);

        $deliveryNote = DeliveryNote::create([
            'order_id' => $order->id,
            'logistics_crew_id' => $crew->id,
            'note_number' => 'SJ-261211-001',
            'setup_date' => '2026-12-19',
            'teardown_date' => '2026-12-22',
            'destination_address' => 'Gedung Serbaguna Kediri',
            'file_path' => null,
        ]);

        $report = FinancialReport::create([
            'created_by' => $admin->id,
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'total_revenue' => 2000000,
            'transaction_count' => 1,
            'format' => ReportFormat::Xlsx,
            'file_path' => 'private/reports/dec-2026.xlsx',
        ]);

        $this->assertSame(Role::Tenant, $tenant->fresh()->role);
        $this->assertSame(Role::Admin, $admin->fresh()->role);
        $this->assertSame(OrderStatus::Approved, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Valid, $payment->fresh()->status);
        $this->assertSame(ReportFormat::Xlsx, $report->fresh()->format);
        $this->assertSame(2000000, $order->fresh()->total_price);

        $this->assertTrue($category->items->contains($item));
        $this->assertTrue($order->user->is($tenant));
        $this->assertTrue($order->validator->is($admin));
        $this->assertTrue($order->items->contains($orderItem));
        $this->assertTrue($order->stockLocks->contains($stockLock));
        $this->assertTrue($order->payment->is($payment));
        $this->assertTrue($order->invoice->is($invoice));
        $this->assertTrue($order->deliveryNote->is($deliveryNote));
        $this->assertTrue($deliveryNote->logisticsCrew->is($crew));
        $this->assertTrue($report->creator->is($admin));
    }

    public function test_payments_order_id_is_unique(): void
    {
        $tenant = User::factory()->create();
        $order = Order::create([
            'user_id' => $tenant->id,
            'code' => 'MSB-261211-002',
            'event_name' => 'Bazar UMKM',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-20',
            'setup_date' => '2026-12-20',
            'teardown_date' => '2026-12-20',
            'location_address' => 'Alun-Alun',
            'total_price' => 500000,
            'status' => OrderStatus::PendingConfirmation,
            'expires_at' => now()->addDay(),
        ]);

        Payment::create([
            'order_id' => $order->id,
            'user_id' => $tenant->id,
            'amount' => 500000,
            'sender_name' => 'Andi',
            'sender_bank' => 'BRI',
            'transferred_at' => '2026-12-11',
            'proof_path' => 'private/proofs/p1.jpg',
            'status' => PaymentStatus::Pending,
        ]);

        $this->expectException(QueryException::class);

        Payment::create([
            'order_id' => $order->id,
            'user_id' => $tenant->id,
            'amount' => 500000,
            'sender_name' => 'Andi',
            'sender_bank' => 'BRI',
            'transferred_at' => '2026-12-11',
            'proof_path' => 'private/proofs/p2.jpg',
            'status' => PaymentStatus::Pending,
        ]);
    }

    public function test_category_with_items_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Backdrop']);
        Item::create([
            'category_id' => $category->id,
            'name' => 'Backdrop 3x2',
            'price_per_day' => 750000,
            'total_stock' => 3,
        ]);

        $this->expectException(QueryException::class);

        $category->delete();
    }

    public function test_order_status_transitions_follow_business_rules(): void
    {
        $this->assertTrue(OrderStatus::PendingConfirmation->canTransitionTo(OrderStatus::Approved));
        $this->assertTrue(OrderStatus::PendingConfirmation->canTransitionTo(OrderStatus::Rejected));
        $this->assertTrue(OrderStatus::PendingConfirmation->canTransitionTo(OrderStatus::Cancelled));
        $this->assertTrue(OrderStatus::PendingConfirmation->canTransitionTo(OrderStatus::Expired));
        $this->assertFalse(OrderStatus::PendingConfirmation->canTransitionTo(OrderStatus::Completed));

        $this->assertTrue(OrderStatus::Approved->canTransitionTo(OrderStatus::Completed));
        $this->assertFalse(OrderStatus::Approved->canTransitionTo(OrderStatus::Cancelled));
        $this->assertFalse(OrderStatus::Rejected->canTransitionTo(OrderStatus::Approved));
        $this->assertFalse(OrderStatus::Expired->canTransitionTo(OrderStatus::Approved));
    }
}

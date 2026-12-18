<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\StockLock;
use App\Models\User;
use App\Services\Document\DocumentService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function createPendingOrderWithPayment(
    User $tenant,
    Item $item,
    string $code,
    int $qty = 1,
    ?CarbonImmutable $expiresAt = null,
): Order {
    $order = Order::create([
        'user_id' => $tenant->id,
        'code' => $code,
        'event_name' => 'Acara '.$code,
        'start_date' => '2026-12-22',
        'end_date' => '2026-12-23',
        'setup_date' => '2026-12-21',
        'teardown_date' => '2026-12-24',
        'location_address' => 'Gedung Serbaguna Kediri',
        'total_price' => $item->price_per_day * $qty * 2,
        'status' => OrderStatus::PendingConfirmation,
        'expires_at' => $expiresAt ?? CarbonImmutable::now('Asia/Jakarta')->addDay(),
    ]);

    OrderItem::create([
        'order_id' => $order->id,
        'item_id' => $item->id,
        'item_name' => $item->name,
        'qty' => $qty,
        'unit_price' => $item->price_per_day,
        'rental_days' => 2,
        'subtotal' => $item->price_per_day * $qty * 2,
    ]);

    Payment::create([
        'order_id' => $order->id,
        'user_id' => $tenant->id,
        'amount' => $order->total_price,
        'sender_name' => $tenant->name,
        'sender_bank' => 'BCA',
        'transferred_at' => CarbonImmutable::now('Asia/Jakarta')->toDateString(),
        'proof_path' => 'private/proofs/sample.jpg',
        'status' => PaymentStatus::Pending,
    ]);

    return $order;
}

it('allows admin to list and filter orders and blocks tenants', function () {
    $admin = User::factory()->admin()->create();
    $tenant = User::factory()->create();
    $category = Category::create(['name' => 'Booth']);
    $item = Item::create([
        'category_id' => $category->id,
        'name' => 'Booth 2x2',
        'price_per_day' => 500_000,
        'total_stock' => 2,
        'is_active' => true,
    ]);

    $pending = createPendingOrderWithPayment($tenant, $item, 'MSB-261218-001');
    $approved = createPendingOrderWithPayment($tenant, $item, 'MSB-261218-002');
    $approved->forceFill(['status' => OrderStatus::Approved])->save();

    $this->actingAs($tenant)
        ->get(route('admin.orders.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['status' => OrderStatus::PendingConfirmation->value]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/orders/index')
            ->has('orders', 1)
            ->where('orders.0.code', $pending->code)
        );
});

it('approves order atomically, locks stock across setup to teardown, and issues invoice and delivery note PDFs', function () {
    Storage::fake(DocumentService::DISK);

    $admin = User::factory()->admin()->create();
    $tenant = User::factory()->create(['phone' => '081234567890']);
    $category = Category::create(['name' => 'Booth']);
    $item = Item::create([
        'category_id' => $category->id,
        'name' => 'Booth Standar',
        'price_per_day' => 500_000,
        'total_stock' => 2,
        'is_active' => true,
    ]);

    $order = createPendingOrderWithPayment($tenant, $item, 'MSB-261218-010', qty: 1);

    $this->actingAs($admin)
        ->post(route('admin.orders.approve', $order))
        ->assertRedirect(route('admin.orders.show', $order));

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Approved);
    expect($order->validated_by)->toBe($admin->id);
    expect($order->payment?->status)->toBe(PaymentStatus::Valid);

    // Locked across 4 days: setup (21), rental (22, 23), teardown (24)
    expect(StockLock::where('order_id', $order->id)->count())->toBe(4);

    $invoice = Invoice::where('order_id', $order->id)->first();
    $deliveryNote = DeliveryNote::where('order_id', $order->id)->first();

    expect($invoice)->not->toBeNull();
    expect($invoice->invoice_number)->toMatch('/^INV-\d{6}-\d{3}$/');
    expect($invoice->file_path)->not->toBeNull();
    Storage::disk(DocumentService::DISK)->assertExists((string) $invoice->file_path);

    expect($deliveryNote)->not->toBeNull();
    expect($deliveryNote->note_number)->toMatch('/^SJ-\d{6}-\d{3}$/');
    expect($deliveryNote->logistics_crew_id)->toBeNull();
    expect($deliveryNote->file_path)->not->toBeNull();
    Storage::disk(DocumentService::DISK)->assertExists((string) $deliveryNote->file_path);
});

it('prevents double booking when two orders compete for the last available unit (NFR-07)', function () {
    Storage::fake(DocumentService::DISK);

    $adminA = User::factory()->admin()->create();
    $adminB = User::factory()->admin()->create();
    $tenantA = User::factory()->create();
    $tenantB = User::factory()->create();

    $category = Category::create(['name' => 'Booth']);
    $item = Item::create([
        'category_id' => $category->id,
        'name' => 'Booth Terbatas',
        'price_per_day' => 500_000,
        'total_stock' => 1,
        'is_active' => true,
    ]);

    $orderA = createPendingOrderWithPayment($tenantA, $item, 'MSB-261218-020', qty: 1);
    $orderB = createPendingOrderWithPayment($tenantB, $item, 'MSB-261218-021', qty: 1);

    // First approval succeeds and locks the single unit
    $this->actingAs($adminA)
        ->post(route('admin.orders.approve', $orderA))
        ->assertRedirect(route('admin.orders.show', $orderA));

    // Second approval for overlapping dates must be rejected cleanly with zero stock_locks added
    $this->actingAs($adminB)
        ->post(route('admin.orders.approve', $orderB))
        ->assertSessionHasErrors('approval');

    expect($orderA->fresh()->status)->toBe(OrderStatus::Approved);
    expect($orderB->fresh()->status)->toBe(OrderStatus::PendingConfirmation);
    expect(StockLock::where('order_id', $orderB->id)->count())->toBe(0);
    expect(Invoice::where('order_id', $orderB->id)->exists())->toBeFalse();
});

it('rejects approval when order has already passed expires_at', function () {
    $admin = User::factory()->admin()->create();
    $tenant = User::factory()->create();
    $category = Category::create(['name' => 'Booth']);
    $item = Item::create([
        'category_id' => $category->id,
        'name' => 'Booth Reguler',
        'price_per_day' => 500_000,
        'total_stock' => 3,
        'is_active' => true,
    ]);

    $expiredOrder = createPendingOrderWithPayment(
        $tenant,
        $item,
        'MSB-261218-030',
        qty: 1,
        expiresAt: CarbonImmutable::now('Asia/Jakarta')->subMinute(),
    );

    $this->actingAs($admin)
        ->post(route('admin.orders.approve', $expiredOrder))
        ->assertSessionHasErrors('approval');

    expect($expiredOrder->fresh()->status)->toBe(OrderStatus::PendingConfirmation);
    expect(StockLock::where('order_id', $expiredOrder->id)->count())->toBe(0);
});

it('requires a reason when rejecting an order and updates both order and payment', function () {
    $admin = User::factory()->admin()->create();
    $tenant = User::factory()->create();
    $category = Category::create(['name' => 'Booth']);
    $item = Item::create([
        'category_id' => $category->id,
        'name' => 'Booth Reguler',
        'price_per_day' => 500_000,
        'total_stock' => 3,
        'is_active' => true,
    ]);

    $order = createPendingOrderWithPayment($tenant, $item, 'MSB-261218-040');

    $this->actingAs($admin)
        ->post(route('admin.orders.reject', $order), ['rejection_reason' => ''])
        ->assertSessionHasErrors('rejection_reason');

    $this->actingAs($admin)
        ->post(route('admin.orders.reject', $order), [
            'rejection_reason' => 'Nominal mutasi rekening tidak cocok.',
        ])
        ->assertRedirect(route('admin.orders.show', $order));

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Rejected);
    expect($order->rejection_reason)->toBe('Nominal mutasi rekening tidak cocok.');
    expect($order->payment?->status)->toBe(PaymentStatus::Rejected);
});

it('enforces tenant isolation on invoice downloads, restricts delivery notes to admin, and regenerates missing PDFs', function () {
    Storage::fake(DocumentService::DISK);

    $admin = User::factory()->admin()->create();
    $tenantA = User::factory()->create();
    $tenantB = User::factory()->create();
    $category = Category::create(['name' => 'Booth']);
    $item = Item::create([
        'category_id' => $category->id,
        'name' => 'Booth Eksklusif',
        'price_per_day' => 700_000,
        'total_stock' => 2,
        'is_active' => true,
    ]);

    $orderA = createPendingOrderWithPayment($tenantA, $item, 'MSB-261218-050');

    $this->actingAs($admin)->post(route('admin.orders.approve', $orderA));

    $invoice = Invoice::where('order_id', $orderA->id)->firstOrFail();
    $deliveryNote = DeliveryNote::where('order_id', $orderA->id)->firstOrFail();

    // Simulate missing PDF file so download regenerates it
    Storage::disk(DocumentService::DISK)->delete((string) $invoice->file_path);
    $invoice->forceFill(['file_path' => null])->save();

    // Owner tenant can download their own invoice (regenerated on the fly)
    $this->actingAs($tenantA)
        ->get(route('invoices.download', $invoice))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($invoice->fresh()->file_path)->not->toBeNull();

    // Another tenant cannot download Tenant A's invoice (NFR-11)
    $this->actingAs($tenantB)
        ->get(route('invoices.download', $invoice))
        ->assertForbidden();

    // Tenants cannot download delivery notes (FR-18)
    $this->actingAs($tenantA)
        ->get(route('delivery-notes.download', $deliveryNote))
        ->assertForbidden();

    // Admin can download both
    $this->actingAs($admin)
        ->get(route('invoices.download', $invoice))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('delivery-notes.download', $deliveryNote))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

<?php

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\StockLock;
use App\Models\User;
use Carbon\CarbonImmutable;

function createActiveItem(string $name = 'Booth Kayu 2x2', int $pricePerDay = 300_000, int $totalStock = 3): Item
{
    $category = Category::query()->firstOrCreate(['name' => 'Booth']);

    return Item::query()->create([
        'category_id' => $category->id,
        'name' => $name,
        'description' => 'Booth pameran standar',
        'price_per_day' => $pricePerDay,
        'total_stock' => $totalStock,
        'is_active' => true,
    ]);
}

test('tenant can view the checkout page', function () {
    $tenant = User::factory()->create(['role' => Role::Tenant]);
    createActiveItem('Booth Portable');

    $this->actingAs($tenant)
        ->get(route('orders.create'))
        ->assertOk();
});

test('guest is redirected to login and admin is forbidden from tenant checkout', function () {
    $this->get(route('orders.create'))
        ->assertRedirect(route('login'));

    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)
        ->get(route('orders.create'))
        ->assertForbidden();
});

test('tenant can create an order with merged duplicate items, snapshots, 24h expiry, and no stock lock', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));

    try {
        $tenant = User::factory()->create(['role' => Role::Tenant]);
        $otherTenant = User::factory()->create(['role' => Role::Tenant]);
        $booth = createActiveItem('Booth Premium', 500_000, 4);
        $backdrop = createActiveItem('Backdrop LED', 250_000, 2);

        $response = $this->actingAs($tenant)->post(route('orders.store'), [
            'user_id' => $otherTenant->id, // Must be ignored (security rule)
            'event_name' => 'Expo Kampus 2026',
            'setup_date' => '2026-12-19',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-22', // 3 rental days
            'teardown_date' => '2026-12-23',
            'location_address' => 'Hall Utama Kampus, Jakarta',
            'items' => [
                ['item_id' => $booth->id, 'qty' => 1],
                ['item_id' => $booth->id, 'qty' => 2], // Duplicate -> merged to qty 3
                ['item_id' => $backdrop->id, 'qty' => 1],
            ],
        ]);

        $response->assertRedirect();

        $order = Order::query()->with('items')->firstOrFail();

        expect($order->user_id)->toBe($tenant->id)
            ->and($order->code)->toBe('MSB-261215-001')
            ->and($order->status)->toBe(OrderStatus::PendingConfirmation)
            ->and($order->expires_at->setTimezone('Asia/Jakarta')->toDateTimeString())->toBe('2026-12-16 10:00:00')
            ->and($order->total_price)->toBe((500_000 * 3 * 3) + (250_000 * 1 * 3))
            ->and($order->items)->toHaveCount(2);

        $boothLine = $order->items->firstWhere('item_id', $booth->id);
        expect($boothLine)->not->toBeNull()
            ->and($boothLine->qty)->toBe(3)
            ->and($boothLine->item_name)->toBe('Booth Premium')
            ->and($boothLine->unit_price)->toBe(500_000)
            ->and($boothLine->rental_days)->toBe(3)
            ->and($boothLine->subtotal)->toBe(4_500_000);

        // BR-02: stock must NOT be locked at checkout.
        expect(StockLock::query()->count())->toBe(0);
    } finally {
        CarbonImmutable::setTestNow();
    }
});

test('order code increments sequentially per day in WIB', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 11:00:00', 'Asia/Jakarta'));

    try {
        $tenant = User::factory()->create(['role' => Role::Tenant]);
        $booth = createActiveItem('Booth Sequential', 200_000, 5);

        $payload = [
            'event_name' => 'Bazar Harian',
            'setup_date' => '2026-12-20',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-21',
            'teardown_date' => '2026-12-21',
            'location_address' => 'Lapangan Timur',
            'items' => [
                ['item_id' => $booth->id, 'qty' => 1],
            ],
        ];

        $this->actingAs($tenant)->post(route('orders.store'), $payload)->assertRedirect();
        $this->actingAs($tenant)->post(route('orders.store'), $payload)->assertRedirect();

        $codes = Order::query()->orderBy('id')->pluck('code')->all();
        expect($codes)->toBe(['MSB-261215-001', 'MSB-261215-002']);
    } finally {
        CarbonImmutable::setTestNow();
    }
});

test('checkout rejects invalid date sequence and past start_date', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 09:00:00', 'Asia/Jakarta'));

    try {
        $tenant = User::factory()->create(['role' => Role::Tenant]);
        $booth = createActiveItem('Booth Date Check', 200_000, 3);

        // Past start_date
        $this->actingAs($tenant)->post(route('orders.store'), [
            'event_name' => 'Past Event',
            'setup_date' => '2026-12-13',
            'start_date' => '2026-12-14',
            'end_date' => '2026-12-15',
            'teardown_date' => '2026-12-16',
            'location_address' => 'Jakarta',
            'items' => [['item_id' => $booth->id, 'qty' => 1]],
        ])->assertSessionHasErrors('start_date');

        // setup_date > start_date
        $this->actingAs($tenant)->post(route('orders.store'), [
            'event_name' => 'Bad Setup',
            'setup_date' => '2026-12-21',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-22',
            'teardown_date' => '2026-12-23',
            'location_address' => 'Jakarta',
            'items' => [['item_id' => $booth->id, 'qty' => 1]],
        ])->assertSessionHasErrors('start_date');

        // end_date < start_date
        $this->actingAs($tenant)->post(route('orders.store'), [
            'event_name' => 'Bad End',
            'setup_date' => '2026-12-20',
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-20',
            'teardown_date' => '2026-12-22',
            'location_address' => 'Jakarta',
            'items' => [['item_id' => $booth->id, 'qty' => 1]],
        ])->assertSessionHasErrors('end_date');

        // teardown_date < end_date
        $this->actingAs($tenant)->post(route('orders.store'), [
            'event_name' => 'Bad Teardown',
            'setup_date' => '2026-12-20',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-22',
            'teardown_date' => '2026-12-21',
            'location_address' => 'Jakarta',
            'items' => [['item_id' => $booth->id, 'qty' => 1]],
        ])->assertSessionHasErrors('teardown_date');

        expect(Order::query()->count())->toBe(0);
    } finally {
        CarbonImmutable::setTestNow();
    }
});

test('checkout is rejected when stock is insufficient on any date in setup to teardown range', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 09:00:00', 'Asia/Jakarta'));

    try {
        $tenant = User::factory()->create(['role' => Role::Tenant]);
        $existingTenant = User::factory()->create(['role' => Role::Tenant]);
        $booth = createActiveItem('Booth Limited', 400_000, 2);

        $existingOrder = Order::query()->create([
            'user_id' => $existingTenant->id,
            'code' => 'MSB-261214-001',
            'event_name' => 'Approved Event',
            'start_date' => '2026-12-19',
            'end_date' => '2026-12-19',
            'setup_date' => '2026-12-19',
            'teardown_date' => '2026-12-19',
            'location_address' => 'Bandung',
            'total_price' => 400_000,
            'status' => OrderStatus::Approved,
            'expires_at' => CarbonImmutable::parse('2026-12-15 09:00:00', 'Asia/Jakarta'),
        ]);

        // 1 unit locked on setup_date (2026-12-19), leaving only 1 unit available
        StockLock::query()->create([
            'item_id' => $booth->id,
            'order_id' => $existingOrder->id,
            'lock_date' => '2026-12-19',
            'locked_qty' => 1,
        ]);

        $this->actingAs($tenant)->post(route('orders.store'), [
            'event_name' => 'Overflow Order',
            'setup_date' => '2026-12-19',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-21',
            'teardown_date' => '2026-12-22',
            'location_address' => 'Jakarta',
            'items' => [['item_id' => $booth->id, 'qty' => 2]],
        ])->assertSessionHasErrors('items');

        expect(Order::query()->where('event_name', 'Overflow Order')->exists())->toBeFalse();
    } finally {
        CarbonImmutable::setTestNow();
    }
});

test('checkout rejects inactive items', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 09:00:00', 'Asia/Jakarta'));

    try {
        $tenant = User::factory()->create(['role' => Role::Tenant]);
        $category = Category::query()->firstOrCreate(['name' => 'Booth']);
        $inactiveItem = Item::query()->create([
            'category_id' => $category->id,
            'name' => 'Booth Nonaktif',
            'price_per_day' => 100_000,
            'total_stock' => 5,
            'is_active' => false,
        ]);

        $this->actingAs($tenant)->post(route('orders.store'), [
            'event_name' => 'Inactive Item Order',
            'setup_date' => '2026-12-20',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-21',
            'teardown_date' => '2026-12-21',
            'location_address' => 'Jakarta',
            'items' => [['item_id' => $inactiveItem->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items');
    } finally {
        CarbonImmutable::setTestNow();
    }
});

<?php

namespace Tests\Feature\Order;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Services\Order\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPricingSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_items_snapshot_preserves_name_and_price_after_catalog_changes(): void
    {
        $tenant = User::factory()->create();
        $category = Category::create(['name' => 'Booth']);

        $item = Item::create([
            'category_id' => $category->id,
            'name' => 'Booth Standar 2x2',
            'description' => 'Booth pameran ukuran 2x2 meter.',
            'price_per_day' => 600_000,
            'total_stock' => 5,
            'is_active' => true,
        ]);

        $orderService = new OrderService;
        $pricing = $orderService->calculatePricing(
            [['item' => $item, 'qty' => 2]],
            '2026-12-20',
            '2026-12-22',
        );

        $order = Order::create([
            'user_id' => $tenant->id,
            'code' => 'MSB-261212-001',
            'event_name' => 'Expo Kampus',
            'setup_date' => '2026-12-19',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-22',
            'teardown_date' => '2026-12-23',
            'location_address' => 'Gedung Serbaguna',
            'total_price' => $pricing['total_price'],
            'status' => OrderStatus::PendingConfirmation,
            'expires_at' => now('Asia/Jakarta')->addHours(24),
        ]);

        $order->items()->createMany($pricing['items']);

        // Mutate the master catalog item after order creation (NFR-10).
        $item->update([
            'name' => 'Booth Standar 2x2 (Harga Baru)',
            'price_per_day' => 950_000,
        ]);

        $order->refresh()->load('items');
        $savedItem = $order->items->first();

        $this->assertNotNull($savedItem);
        $this->assertSame('Booth Standar 2x2', $savedItem->item_name);
        $this->assertSame(600_000, $savedItem->unit_price);
        $this->assertSame(2, $savedItem->qty);
        $this->assertSame(3, $savedItem->rental_days);
        $this->assertSame(3_600_000, $savedItem->subtotal);
        $this->assertSame(3_600_000, $order->total_price);
    }
}

<?php

namespace Tests\Feature\Catalog;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockLock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Feature tests for FR-04 catalog item management: CRUD, photo upload, filters,
 * deactivation without deleting order history, and role-based access control.
 */
class ItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_filter_items(): void
    {
        $admin = User::factory()->admin()->create();
        $booth = Category::factory()->create(['name' => 'Booth']);
        $backdrop = Category::factory()->create(['name' => 'Backdrop']);

        Item::factory()->create([
            'category_id' => $booth->id,
            'name' => 'Booth Standar 2x2',
            'is_active' => true,
        ]);
        Item::factory()->inactive()->create([
            'category_id' => $backdrop->id,
            'name' => 'Backdrop LED 4x3',
        ]);

        $this->actingAs($admin)
            ->get(route('catalog.items.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/items/index')
                ->has('items', 2)
                ->where('items.0.name', 'Backdrop LED 4x3')
                ->where('items.1.name', 'Booth Standar 2x2')
                ->has('categories', 2),
            );

        $this->actingAs($admin)
            ->get(route('catalog.items.index', [
                'search' => 'Booth',
                'category_id' => $booth->id,
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/items/index')
                ->has('items', 1)
                ->where('items.0.name', 'Booth Standar 2x2'),
            );

        $this->actingAs($admin)
            ->get(route('catalog.items.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/items/index')
                ->has('items', 1)
                ->where('items.0.name', 'Backdrop LED 4x3'),
            );
    }

    public function test_admin_can_create_item_with_photo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['name' => 'Booth']);
        $photo = UploadedFile::fake()->image('booth.jpg', 800, 600);

        $this->actingAs($admin)
            ->post(route('catalog.items.store'), [
                'category_id' => $category->id,
                'name' => 'Booth Premium 3x3',
                'description' => 'Booth rangka aluminium dengan lampu LED.',
                'price_per_day' => 950000,
                'total_stock' => 4,
                'photo' => $photo,
            ])
            ->assertRedirect(route('catalog.items.index'));

        $item = Item::where('name', 'Booth Premium 3x3')->firstOrFail();

        $this->assertSame($category->id, $item->category_id);
        $this->assertSame(950000, $item->price_per_day);
        $this->assertSame(4, $item->total_stock);
        $this->assertTrue($item->is_active);
        $this->assertNotNull($item->photo_path);
        Storage::disk('public')->assertExists($item->photo_path);
    }

    public function test_admin_can_update_item_replace_and_remove_photo_without_changing_order_snapshots(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $tenant = User::factory()->create();
        $booth = Category::factory()->create(['name' => 'Booth']);
        $backdrop = Category::factory()->create(['name' => 'Backdrop']);

        $initialPhoto = UploadedFile::fake()->image('initial.png')->store('items', 'public');
        $item = Item::factory()->create([
            'category_id' => $booth->id,
            'name' => 'Booth Lama',
            'price_per_day' => 500000,
            'total_stock' => 3,
            'photo_path' => $initialPhoto,
        ]);

        $order = Order::create([
            'user_id' => $tenant->id,
            'code' => 'MSB-261212-001',
            'event_name' => 'Bazar Kampus',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-21',
            'setup_date' => '2026-12-19',
            'teardown_date' => '2026-12-22',
            'location_address' => 'Jl. Pendidikan No. 1',
            'total_price' => 1000000,
            'status' => OrderStatus::Approved,
            'expires_at' => now()->addHours(24),
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'item_id' => $item->id,
            'item_name' => 'Booth Lama',
            'qty' => 1,
            'unit_price' => 500000,
            'rental_days' => 2,
            'subtotal' => 1000000,
        ]);

        $newPhoto = UploadedFile::fake()->image('replacement.webp');

        $this->actingAs($admin)
            ->put(route('catalog.items.update', $item), [
                'category_id' => $backdrop->id,
                'name' => 'Booth Baru',
                'description' => 'Deskripsi diperbarui.',
                'price_per_day' => 750000,
                'total_stock' => 5,
                'photo' => $newPhoto,
            ])
            ->assertRedirect(route('catalog.items.index'));

        $item->refresh();
        $orderItem->refresh();

        $this->assertSame($backdrop->id, $item->category_id);
        $this->assertSame('Booth Baru', $item->name);
        $this->assertSame(750000, $item->price_per_day);
        $this->assertSame(5, $item->total_stock);
        $this->assertNotNull($item->photo_path);
        $this->assertNotSame($initialPhoto, $item->photo_path);
        Storage::disk('public')->assertMissing($initialPhoto);
        Storage::disk('public')->assertExists($item->photo_path);

        // Historical order snapshot must stay unchanged (NFR-10).
        $this->assertSame('Booth Lama', $orderItem->item_name);
        $this->assertSame(500000, $orderItem->unit_price);

        $replacedPhoto = $item->photo_path;

        $this->actingAs($admin)
            ->put(route('catalog.items.update', $item), [
                'category_id' => $backdrop->id,
                'name' => 'Booth Baru',
                'description' => 'Tanpa foto.',
                'price_per_day' => 750000,
                'total_stock' => 5,
                'remove_photo' => true,
            ])
            ->assertRedirect(route('catalog.items.index'));

        $item->refresh();
        $this->assertNull($item->photo_path);
        Storage::disk('public')->assertMissing($replacedPhoto);
    }

    public function test_deactivating_item_preserves_order_history_and_stock_locks(): void
    {
        $admin = User::factory()->admin()->create();
        $tenant = User::factory()->create();
        $item = Item::factory()->create(['is_active' => true]);

        $order = Order::create([
            'user_id' => $tenant->id,
            'code' => 'MSB-261212-002',
            'event_name' => 'Expo UMKM',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-20',
            'setup_date' => '2026-12-19',
            'teardown_date' => '2026-12-21',
            'location_address' => 'Gedung Serbaguna',
            'total_price' => $item->price_per_day,
            'status' => OrderStatus::Approved,
            'expires_at' => now()->addHours(24),
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'qty' => 1,
            'unit_price' => $item->price_per_day,
            'rental_days' => 1,
            'subtotal' => $item->price_per_day,
        ]);

        $stockLock = StockLock::create([
            'item_id' => $item->id,
            'order_id' => $order->id,
            'lock_date' => '2026-12-20',
            'locked_qty' => 1,
        ]);

        $this->actingAs($admin)
            ->patch(route('catalog.items.toggle-active', $item))
            ->assertRedirect(route('catalog.items.index'));

        $this->assertFalse($item->fresh()->is_active);
        $this->assertFalse(Item::query()->active()->whereKey($item->id)->exists());
        $this->assertDatabaseHas('order_items', ['id' => $orderItem->id]);
        $this->assertDatabaseHas('stock_locks', ['id' => $stockLock->id]);

        // Admin can also reactivate the item back to the public catalog.
        $this->actingAs($admin)
            ->patch(route('catalog.items.toggle-active', $item))
            ->assertRedirect(route('catalog.items.index'));

        $this->assertTrue($item->fresh()->is_active);
        $this->assertTrue(Item::query()->active()->whereKey($item->id)->exists());
    }

    public function test_invalid_item_payload_is_rejected(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        Item::factory()->create([
            'category_id' => $category->id,
            'name' => 'Booth Unik',
        ]);

        $this->actingAs($admin)
            ->post(route('catalog.items.store'), [
                'category_id' => 99999,
                'name' => 'Booth Unik',
                'price_per_day' => 0,
                'total_stock' => -1,
                'photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'category_id',
                'name',
                'price_per_day',
                'total_stock',
                'photo',
            ]);
    }

    public function test_tenant_is_forbidden_from_managing_items(): void
    {
        $tenant = User::factory()->create();
        $category = Category::factory()->create();
        $item = Item::factory()->create(['category_id' => $category->id]);

        $payload = [
            'category_id' => $category->id,
            'name' => 'Booth Terlarang',
            'price_per_day' => 500000,
            'total_stock' => 2,
        ];

        $this->actingAs($tenant)->get(route('catalog.items.index'))->assertForbidden();
        $this->actingAs($tenant)->post(route('catalog.items.store'), $payload)->assertForbidden();
        $this->actingAs($tenant)->put(route('catalog.items.update', $item), $payload)->assertForbidden();
        $this->actingAs($tenant)->patch(route('catalog.items.toggle-active', $item))->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('catalog.items.index'))->assertRedirect(route('login'));
    }
}

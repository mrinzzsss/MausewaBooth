<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function createDashboardOrder(
    User $tenant,
    string $code,
    OrderStatus $status,
    int $totalPrice,
    ?CarbonImmutable $createdAt = null,
): Order {
    $order = Order::create([
        'user_id' => $tenant->id,
        'code' => $code,
        'event_name' => 'Event '.$code,
        'start_date' => '2026-12-20',
        'end_date' => '2026-12-21',
        'setup_date' => '2026-12-19',
        'teardown_date' => '2026-12-22',
        'location_address' => 'Jl. Merdeka No. 1, Kediri',
        'total_price' => $totalPrice,
        'status' => $status,
        'expires_at' => CarbonImmutable::now('Asia/Jakarta')->addDay(),
    ]);

    if ($createdAt !== null) {
        $order->forceFill([
            'created_at' => $createdAt->utc(),
            'updated_at' => $createdAt->utc(),
        ])->save();
    }

    return $order;
}

it('shows accurate order status counts, valid payment revenue, and transaction chart to admin', function () {
    $nowWib = CarbonImmutable::now('Asia/Jakarta')->startOfDay()->addHours(10);
    CarbonImmutable::setTestNow($nowWib);

    $admin = User::factory()->admin()->create();
    $tenant = User::factory()->create(['name' => 'Penyewa Uji']);

    $category = Category::create(['name' => 'Booth']);
    Item::create([
        'category_id' => $category->id,
        'name' => 'Booth Aktif',
        'price_per_day' => 500_000,
        'total_stock' => 3,
        'is_active' => true,
    ]);
    Item::create([
        'category_id' => $category->id,
        'name' => 'Booth Nonaktif',
        'price_per_day' => 400_000,
        'total_stock' => 2,
        'is_active' => false,
    ]);

    $pendingOrder = createDashboardOrder($tenant, 'MSB-261218-001', OrderStatus::PendingConfirmation, 1_000_000, $nowWib);
    $approvedOrder = createDashboardOrder($tenant, 'MSB-261218-002', OrderStatus::Approved, 1_500_000, $nowWib);
    $completedOrder = createDashboardOrder($tenant, 'MSB-261216-001', OrderStatus::Completed, 2_000_000, $nowWib->subDays(2));
    $rejectedOrder = createDashboardOrder($tenant, 'MSB-261217-001', OrderStatus::Rejected, 750_000, $nowWib->subDay());
    createDashboardOrder($tenant, 'MSB-261217-002', OrderStatus::Cancelled, 500_000, $nowWib->subDay());
    createDashboardOrder($tenant, 'MSB-261217-003', OrderStatus::Expired, 600_000, $nowWib->subDay());

    // Valid payments (counted in total_revenue = 1.500.000 + 2.000.000 = 3.500.000)
    Payment::create([
        'order_id' => $approvedOrder->id,
        'user_id' => $tenant->id,
        'amount' => 1_500_000,
        'sender_name' => 'Penyewa Uji',
        'sender_bank' => 'BCA',
        'transferred_at' => $nowWib->toDateString(),
        'proof_path' => 'private/proofs/approved.jpg',
        'status' => PaymentStatus::Valid,
    ]);
    Payment::create([
        'order_id' => $completedOrder->id,
        'user_id' => $tenant->id,
        'amount' => 2_000_000,
        'sender_name' => 'Penyewa Uji',
        'sender_bank' => 'Mandiri',
        'transferred_at' => $nowWib->subDays(2)->toDateString(),
        'proof_path' => 'private/proofs/completed.jpg',
        'status' => PaymentStatus::Valid,
    ]);

    // Pending & rejected payments must NOT be counted in total_revenue
    Payment::create([
        'order_id' => $pendingOrder->id,
        'user_id' => $tenant->id,
        'amount' => 1_000_000,
        'sender_name' => 'Penyewa Uji',
        'sender_bank' => 'BRI',
        'transferred_at' => $nowWib->toDateString(),
        'proof_path' => 'private/proofs/pending.jpg',
        'status' => PaymentStatus::Pending,
    ]);
    Payment::create([
        'order_id' => $rejectedOrder->id,
        'user_id' => $tenant->id,
        'amount' => 750_000,
        'sender_name' => 'Penyewa Uji',
        'sender_bank' => 'BNI',
        'transferred_at' => $nowWib->subDay()->toDateString(),
        'proof_path' => 'private/proofs/rejected.jpg',
        'status' => PaymentStatus::Rejected,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('summary.total_orders', 6)
            ->where('summary.total_revenue', 3_500_000)
            ->where('summary.valid_payments_count', 2)
            ->where('summary.pending_revenue', 1_000_000)
            ->where('summary.pending_payments_count', 1)
            ->where('summary.active_items_count', 1)
            ->has('status_counts', 6)
            ->where('status_counts.0.status', OrderStatus::PendingConfirmation->value)
            ->where('status_counts.0.count', 1)
            ->where('status_counts.1.status', OrderStatus::Approved->value)
            ->where('status_counts.1.count', 1)
            ->where('status_counts.2.status', OrderStatus::Rejected->value)
            ->where('status_counts.2.count', 1)
            ->where('status_counts.3.status', OrderStatus::Cancelled->value)
            ->where('status_counts.3.count', 1)
            ->where('status_counts.4.status', OrderStatus::Expired->value)
            ->where('status_counts.4.count', 1)
            ->where('status_counts.5.status', OrderStatus::Completed->value)
            ->where('status_counts.5.count', 1)
            ->has('transaction_chart', 14)
            ->where('transaction_chart.13.date', $nowWib->toDateString())
            ->where('transaction_chart.13.orders_count', 2)
            ->where('transaction_chart.13.revenue', 1_500_000)
            ->where('transaction_chart.11.date', $nowWib->subDays(2)->toDateString())
            ->where('transaction_chart.11.orders_count', 1)
            ->where('transaction_chart.11.revenue', 2_000_000)
            ->has('recent_orders', 5)
            ->where('recent_orders.0.tenant_name', 'Penyewa Uji')
        );

    CarbonImmutable::setTestNow();
});

it('forbids tenants and redirects guests from the admin dashboard', function () {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));

    $tenant = User::factory()->create();

    $this->actingAs($tenant)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

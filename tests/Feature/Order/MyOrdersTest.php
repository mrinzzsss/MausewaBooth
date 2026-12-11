<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function makeOrder(User $tenant, OrderStatus $status, ?string $rejectionReason = null): Order
{
    return Order::query()->create([
        'user_id' => $tenant->id,
        'code' => 'MSB-261215-'.str_pad((string) (Order::query()->count() + 1), 3, '0', STR_PAD_LEFT),
        'event_name' => 'Event '.$status->value,
        'start_date' => '2026-12-20',
        'end_date' => '2026-12-21',
        'setup_date' => '2026-12-19',
        'teardown_date' => '2026-12-22',
        'location_address' => 'Jakarta Selatan',
        'total_price' => 1_000_000,
        'status' => $status,
        'rejection_reason' => $rejectionReason,
        'expires_at' => CarbonImmutable::now('Asia/Jakarta')->addHours(24),
    ]);
}

test('tenant sees only their own orders with status, rejection reason, and invoice metadata without leaking raw paths', function () {
    $tenantA = User::factory()->create(['role' => Role::Tenant]);
    $tenantB = User::factory()->create(['role' => Role::Tenant]);

    $approvedOrder = makeOrder($tenantA, OrderStatus::Approved);
    Invoice::query()->create([
        'order_id' => $approvedOrder->id,
        'invoice_number' => 'INV-261215-001',
        'issued_date' => '2026-12-15',
        'total_amount' => 1_000_000,
        'file_path' => 'invoices/INV-261215-001.pdf',
    ]);
    Payment::query()->create([
        'order_id' => $approvedOrder->id,
        'user_id' => $tenantA->id,
        'amount' => 1_000_000,
        'sender_name' => 'Tenant A',
        'sender_bank' => 'BCA',
        'transferred_at' => '2026-12-15',
        'proof_path' => 'payment-proofs/secret-path.jpg',
        'status' => PaymentStatus::Valid,
    ]);

    $rejectedOrder = makeOrder($tenantA, OrderStatus::Rejected, 'Mutasi rekening tidak ditemukan');
    makeOrder($tenantB, OrderStatus::PendingConfirmation); // Must not appear for Tenant A

    $this->actingAs($tenantA)
        ->get(route('orders.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('orders/index')
            ->has('orders', 2)
            ->where('orders.0.id', $rejectedOrder->id)
            ->where('orders.0.status', OrderStatus::Rejected->value)
            ->where('orders.0.rejection_reason', 'Mutasi rekening tidak ditemukan')
            ->where('orders.1.id', $approvedOrder->id)
            ->where('orders.1.status', OrderStatus::Approved->value)
            ->where('orders.1.invoice.invoice_number', 'INV-261215-001')
            ->missing('orders.1.payment.proof_path')
            ->missing('orders.1.invoice.file_path')
        );
});

test('tenant can view their own order detail but cannot access another tenant order', function () {
    $tenantA = User::factory()->create(['role' => Role::Tenant]);
    $tenantB = User::factory()->create(['role' => Role::Tenant]);

    $orderA = makeOrder($tenantA, OrderStatus::PendingConfirmation);

    $this->actingAs($tenantA)
        ->get(route('orders.show', $orderA))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('orders/show')
            ->where('order.id', $orderA->id)
            ->where('order.code', $orderA->code)
        );

    // NFR-11: Tenant B manipulating ID to view Tenant A's order must be forbidden.
    $this->actingAs($tenantB)
        ->get(route('orders.show', $orderA))
        ->assertForbidden();
});

test('guest is redirected to login and admin is forbidden from tenant My Orders page', function () {
    $this->get(route('orders.index'))
        ->assertRedirect(route('login'));

    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)
        ->get(route('orders.index'))
        ->assertForbidden();
});

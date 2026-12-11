<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Order\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function createPendingOrderFor(User $tenant, int $totalPrice = 1_500_000, OrderStatus $status = OrderStatus::PendingConfirmation): Order
{
    return Order::query()->create([
        'user_id' => $tenant->id,
        'code' => 'MSB-261215-'.str_pad((string) (Order::query()->count() + 1), 3, '0', STR_PAD_LEFT),
        'event_name' => 'Festival UMKM',
        'start_date' => '2026-12-20',
        'end_date' => '2026-12-22',
        'setup_date' => '2026-12-19',
        'teardown_date' => '2026-12-23',
        'location_address' => 'Gedung Serbaguna',
        'total_price' => $totalPrice,
        'status' => $status,
        'expires_at' => CarbonImmutable::now('Asia/Jakarta')->addHours(24),
    ]);
}

test('tenant can upload transfer proof to private storage and create pending payment', function () {
    Storage::fake(PaymentService::PROOF_DISK);
    Storage::fake('public');

    $tenant = User::factory()->create(['role' => Role::Tenant]);
    $order = createPendingOrderFor($tenant, 1_500_000);

    $file = UploadedFile::fake()->image('bukti-transfer.jpg', 800, 600);

    $this->actingAs($tenant)
        ->post(route('orders.payment.store', $order), [
            'amount' => 1_500_000,
            'sender_name' => 'Rina Kartika',
            'sender_bank' => 'BCA',
            'transferred_at' => '2026-12-15',
            'proof' => $file,
        ])
        ->assertRedirect();

    $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

    expect($payment->user_id)->toBe($tenant->id)
        ->and($payment->amount)->toBe(1_500_000)
        ->and($payment->sender_name)->toBe('Rina Kartika')
        ->and($payment->sender_bank)->toBe('BCA')
        ->and($payment->status)->toBe(PaymentStatus::Pending);

    Storage::disk(PaymentService::PROOF_DISK)->assertExists($payment->proof_path);
    Storage::disk('public')->assertMissing($payment->proof_path);
});

test('upload rejects mismatched transfer amount, non-image files, and oversized files', function () {
    Storage::fake(PaymentService::PROOF_DISK);

    $tenant = User::factory()->create(['role' => Role::Tenant]);
    $order = createPendingOrderFor($tenant, 1_500_000);

    // Mismatched amount
    $this->actingAs($tenant)
        ->post(route('orders.payment.store', $order), [
            'amount' => 1_000_000,
            'sender_name' => 'Rina Kartika',
            'sender_bank' => 'BCA',
            'transferred_at' => '2026-12-15',
            'proof' => UploadedFile::fake()->image('bukti.png'),
        ])
        ->assertSessionHasErrors('amount');

    // Non-image file (PDF)
    $this->actingAs($tenant)
        ->post(route('orders.payment.store', $order), [
            'amount' => 1_500_000,
            'sender_name' => 'Rina Kartika',
            'sender_bank' => 'BCA',
            'transferred_at' => '2026-12-15',
            'proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('proof');

    // Oversized image (> 2048 KB)
    $this->actingAs($tenant)
        ->post(route('orders.payment.store', $order), [
            'amount' => 1_500_000,
            'sender_name' => 'Rina Kartika',
            'sender_bank' => 'BCA',
            'transferred_at' => '2026-12-15',
            'proof' => UploadedFile::fake()->image('oversized.jpg')->size(3000),
        ])
        ->assertSessionHasErrors('proof');

    expect(Payment::query()->count())->toBe(0);
});

test('order can only have one payment and cannot upload when not pending confirmation', function () {
    Storage::fake(PaymentService::PROOF_DISK);

    $tenant = User::factory()->create(['role' => Role::Tenant]);
    $pendingOrder = createPendingOrderFor($tenant, 900_000);

    $this->actingAs($tenant)
        ->post(route('orders.payment.store', $pendingOrder), [
            'amount' => 900_000,
            'sender_name' => 'Budi',
            'sender_bank' => 'Mandiri',
            'transferred_at' => '2026-12-15',
            'proof' => UploadedFile::fake()->image('first.jpg'),
        ])
        ->assertRedirect();

    // Second upload for same order must be rejected
    $this->actingAs($tenant)
        ->post(route('orders.payment.store', $pendingOrder), [
            'amount' => 900_000,
            'sender_name' => 'Budi',
            'sender_bank' => 'Mandiri',
            'transferred_at' => '2026-12-15',
            'proof' => UploadedFile::fake()->image('second.jpg'),
        ])
        ->assertSessionHasErrors('proof');

    expect(Payment::query()->where('order_id', $pendingOrder->id)->count())->toBe(1);

    // Approved order cannot upload payment
    $approvedOrder = createPendingOrderFor($tenant, 900_000, OrderStatus::Approved);

    $this->actingAs($tenant)
        ->post(route('orders.payment.store', $approvedOrder), [
            'amount' => 900_000,
            'sender_name' => 'Budi',
            'sender_bank' => 'Mandiri',
            'transferred_at' => '2026-12-15',
            'proof' => UploadedFile::fake()->image('late.jpg'),
        ])
        ->assertForbidden();
});

test('tenant isolation prevents accessing or uploading payment for another tenant order while admin and owner can view proof', function () {
    Storage::fake(PaymentService::PROOF_DISK);

    $tenantA = User::factory()->create(['role' => Role::Tenant]);
    $tenantB = User::factory()->create(['role' => Role::Tenant]);
    $admin = User::factory()->create(['role' => Role::Admin]);

    $orderA = createPendingOrderFor($tenantA, 1_200_000);

    // Tenant B cannot view payment page or upload for Tenant A's order (NFR-11)
    $this->actingAs($tenantB)
        ->get(route('orders.payment.create', $orderA))
        ->assertForbidden();

    $this->actingAs($tenantB)
        ->post(route('orders.payment.store', $orderA), [
            'amount' => 1_200_000,
            'sender_name' => 'Penyewa B',
            'sender_bank' => 'BRI',
            'transferred_at' => '2026-12-15',
            'proof' => UploadedFile::fake()->image('hack.jpg'),
        ])
        ->assertForbidden();

    // Tenant A uploads proof
    $this->actingAs($tenantA)
        ->post(route('orders.payment.store', $orderA), [
            'amount' => 1_200_000,
            'sender_name' => 'Penyewa A',
            'sender_bank' => 'BCA',
            'transferred_at' => '2026-12-15',
            'proof' => UploadedFile::fake()->image('proof-a.jpg'),
        ])
        ->assertRedirect();

    // Tenant B cannot view Tenant A's private proof (NFR-06, NFR-11)
    $this->actingAs($tenantB)
        ->get(route('orders.payment.proof', $orderA))
        ->assertForbidden();

    // Owner (Tenant A) and Admin CAN view the proof (NFR-06)
    $this->actingAs($tenantA)
        ->get(route('orders.payment.proof', $orderA))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('orders.payment.proof', $orderA))
        ->assertOk();
});

<?php

use App\Enums\OrderStatus;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use App\Services\Document\DocumentNumberService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('generates sequential daily codes for orders, invoices, and delivery notes in WIB', function () {
    $service = app(DocumentNumberService::class);
    $wibMorning = CarbonImmutable::parse('2026-12-18 09:00:00', 'Asia/Jakarta');

    expect($service->generateOrderCode($wibMorning))->toBe('MSB-261218-001');
    expect($service->generateInvoiceNumber($wibMorning))->toBe('INV-261218-001');
    expect($service->generateDeliveryNoteNumber($wibMorning))->toBe('SJ-261218-001');
});

it('increments sequence per day in WIB and resets across midnight WIB', function () {
    $service = app(DocumentNumberService::class);
    $tenant = User::factory()->create();

    $beforeMidnightWib = CarbonImmutable::parse('2026-12-18 23:55:00', 'Asia/Jakarta');
    $afterMidnightWib = CarbonImmutable::parse('2026-12-19 00:05:00', 'Asia/Jakarta');

    $order1 = Order::create([
        'user_id' => $tenant->id,
        'code' => $service->generateOrderCode($beforeMidnightWib),
        'event_name' => 'Event 1',
        'start_date' => '2026-12-20',
        'end_date' => '2026-12-20',
        'setup_date' => '2026-12-20',
        'teardown_date' => '2026-12-20',
        'location_address' => 'Kediri',
        'total_price' => 500_000,
        'status' => OrderStatus::Approved,
        'expires_at' => $beforeMidnightWib->addDay(),
    ]);

    $invoice1 = Invoice::create([
        'order_id' => $order1->id,
        'invoice_number' => $service->generateInvoiceNumber($beforeMidnightWib),
        'issued_date' => $beforeMidnightWib->toDateString(),
        'total_amount' => 500_000,
    ]);

    $note1 = DeliveryNote::create([
        'order_id' => $order1->id,
        'note_number' => $service->generateDeliveryNoteNumber($beforeMidnightWib),
        'setup_date' => '2026-12-20',
        'teardown_date' => '2026-12-20',
        'destination_address' => 'Kediri',
    ]);

    expect($order1->code)->toBe('MSB-261218-001');
    expect($invoice1->invoice_number)->toBe('INV-261218-001');
    expect($note1->note_number)->toBe('SJ-261218-001');

    expect($service->generateOrderCode($beforeMidnightWib))->toBe('MSB-261218-002');
    expect($service->generateInvoiceNumber($beforeMidnightWib))->toBe('INV-261218-002');
    expect($service->generateDeliveryNoteNumber($beforeMidnightWib))->toBe('SJ-261218-002');

    // Midnight WIB resets sequence to 001 for the new WIB date
    expect($service->generateOrderCode($afterMidnightWib))->toBe('MSB-261219-001');
    expect($service->generateInvoiceNumber($afterMidnightWib))->toBe('INV-261219-001');
    expect($service->generateDeliveryNoteNumber($afterMidnightWib))->toBe('SJ-261219-001');
});

it('produces unique sequential numbers across repeated concurrent-style invocations', function () {
    $service = app(DocumentNumberService::class);
    $tenant = User::factory()->create();
    $now = CarbonImmutable::parse('2026-12-18 14:00:00', 'Asia/Jakarta');

    $issuedInvoices = [];
    for ($i = 1; $i <= 5; $i++) {
        $order = Order::create([
            'user_id' => $tenant->id,
            'code' => $service->generateOrderCode($now),
            'event_name' => 'Event '.$i,
            'start_date' => '2026-12-22',
            'end_date' => '2026-12-22',
            'setup_date' => '2026-12-22',
            'teardown_date' => '2026-12-22',
            'location_address' => 'Kediri',
            'total_price' => 500_000,
            'status' => OrderStatus::Approved,
            'expires_at' => $now->addDay(),
        ]);

        $invoiceNumber = $service->generateInvoiceNumber($now);
        Invoice::create([
            'order_id' => $order->id,
            'invoice_number' => $invoiceNumber,
            'issued_date' => $now->toDateString(),
            'total_amount' => 500_000,
        ]);

        $issuedInvoices[] = $invoiceNumber;
    }

    expect(array_unique($issuedInvoices))->toHaveCount(5);
    expect($issuedInvoices)->toBe([
        'INV-261218-001',
        'INV-261218-002',
        'INV-261218-003',
        'INV-261218-004',
        'INV-261218-005',
    ]);
});

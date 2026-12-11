<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\LogisticsCrew;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\StockLock;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class OrderSeeder extends Seeder
{
    /**
     * Seed sample orders across different statuses for both tenants.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@mausewabooth.test')->firstOrFail();
        $tenant1 = User::where('email', 'penyewa1@mausewabooth.test')->firstOrFail();
        $tenant2 = User::where('email', 'penyewa2@mausewabooth.test')->firstOrFail();

        $boothStd = Item::where('name', 'Booth Standar 2x2')->firstOrFail();
        $backdropStage = Item::where('name', 'Backdrop Panggung 3x2')->firstOrFail();
        $crewAlpha = LogisticsCrew::where('name', 'Tim Logistik Alpha')->first();

        $baseDate = Carbon::now('Asia/Jakarta')->startOfDay();

        // 1. Pending confirmation order (Tenant 1) — stock not locked yet
        $pendingOrder = Order::firstOrCreate(
            ['code' => 'MSB-261211-001'],
            [
                'user_id' => $tenant1->id,
                'event_name' => 'Festival UMKM Kampus',
                'start_date' => $baseDate->copy()->addDays(5)->toDateString(),
                'end_date' => $baseDate->copy()->addDays(6)->toDateString(),
                'setup_date' => $baseDate->copy()->addDays(4)->toDateString(),
                'teardown_date' => $baseDate->copy()->addDays(7)->toDateString(),
                'location_address' => 'Lapangan Utama Kampus, Kediri',
                'total_price' => 2000000,
                'status' => OrderStatus::PendingConfirmation,
                'expires_at' => Carbon::now('Asia/Jakarta')->addHours(20),
            ],
        );

        OrderItem::firstOrCreate(
            ['order_id' => $pendingOrder->id, 'item_id' => $boothStd->id],
            [
                'item_name' => $boothStd->name,
                'qty' => 2,
                'unit_price' => $boothStd->price_per_day,
                'rental_days' => 2,
                'subtotal' => 2000000,
            ],
        );

        Payment::firstOrCreate(
            ['order_id' => $pendingOrder->id],
            [
                'user_id' => $tenant1->id,
                'amount' => 2000000,
                'sender_name' => 'Panitia Expo Kampus',
                'sender_bank' => 'BCA',
                'transferred_at' => $baseDate->toDateString(),
                'proof_path' => 'private/proofs/sample-pending.jpg',
                'status' => PaymentStatus::Pending,
            ],
        );

        // 2. Approved order (Tenant 1) — stock locked across setup_date..teardown_date, invoice & delivery note issued
        $approvedSetup = $baseDate->copy()->addDays(10);
        $approvedTeardown = $baseDate->copy()->addDays(12);
        $approvedOrder = Order::firstOrCreate(
            ['code' => 'MSB-261211-002'],
            [
                'user_id' => $tenant1->id,
                'validated_by' => $admin->id,
                'event_name' => 'Seminar Nasional Teknologi',
                'start_date' => $baseDate->copy()->addDays(11)->toDateString(),
                'end_date' => $baseDate->copy()->addDays(11)->toDateString(),
                'setup_date' => $approvedSetup->toDateString(),
                'teardown_date' => $approvedTeardown->toDateString(),
                'location_address' => 'Auditorium Lt. 3, Kediri',
                'total_price' => 600000,
                'status' => OrderStatus::Approved,
                'expires_at' => Carbon::now('Asia/Jakarta')->addDay(),
                'validated_at' => Carbon::now('Asia/Jakarta'),
            ],
        );

        OrderItem::firstOrCreate(
            ['order_id' => $approvedOrder->id, 'item_id' => $backdropStage->id],
            [
                'item_name' => $backdropStage->name,
                'qty' => 1,
                'unit_price' => $backdropStage->price_per_day,
                'rental_days' => 1,
                'subtotal' => 600000,
            ],
        );

        for ($date = $approvedSetup->copy(); $date->lte($approvedTeardown); $date->addDay()) {
            StockLock::firstOrCreate(
                [
                    'order_id' => $approvedOrder->id,
                    'item_id' => $backdropStage->id,
                    'lock_date' => $date->toDateString(),
                ],
                ['locked_qty' => 1],
            );
        }

        Payment::firstOrCreate(
            ['order_id' => $approvedOrder->id],
            [
                'user_id' => $tenant1->id,
                'amount' => 600000,
                'sender_name' => 'Panitia Expo Kampus',
                'sender_bank' => 'Mandiri',
                'transferred_at' => $baseDate->toDateString(),
                'proof_path' => 'private/proofs/sample-approved.jpg',
                'status' => PaymentStatus::Valid,
            ],
        );

        Invoice::firstOrCreate(
            ['order_id' => $approvedOrder->id],
            [
                'invoice_number' => 'INV-261211-001',
                'issued_date' => $baseDate->toDateString(),
                'total_amount' => 600000,
                'file_path' => null,
            ],
        );

        DeliveryNote::firstOrCreate(
            ['order_id' => $approvedOrder->id],
            [
                'logistics_crew_id' => null,
                'note_number' => 'SJ-261211-001',
                'setup_date' => $approvedSetup->toDateString(),
                'teardown_date' => $approvedTeardown->toDateString(),
                'destination_address' => 'Auditorium Lt. 3, Kediri',
                'file_path' => null,
            ],
        );

        // 3. Rejected order (Tenant 2)
        $rejectedOrder = Order::firstOrCreate(
            ['code' => 'MSB-261211-003'],
            [
                'user_id' => $tenant2->id,
                'validated_by' => $admin->id,
                'event_name' => 'Bazar Akhir Pekan',
                'start_date' => $baseDate->copy()->addDays(8)->toDateString(),
                'end_date' => $baseDate->copy()->addDays(8)->toDateString(),
                'setup_date' => $baseDate->copy()->addDays(8)->toDateString(),
                'teardown_date' => $baseDate->copy()->addDays(8)->toDateString(),
                'location_address' => 'Alun-Alun Kota Kediri',
                'total_price' => 500000,
                'status' => OrderStatus::Rejected,
                'rejection_reason' => 'Nominal transfer tidak sesuai mutasi rekening.',
                'expires_at' => Carbon::now('Asia/Jakarta')->addHours(12),
                'validated_at' => Carbon::now('Asia/Jakarta'),
            ],
        );

        OrderItem::firstOrCreate(
            ['order_id' => $rejectedOrder->id, 'item_id' => $boothStd->id],
            [
                'item_name' => $boothStd->name,
                'qty' => 1,
                'unit_price' => $boothStd->price_per_day,
                'rental_days' => 1,
                'subtotal' => 500000,
            ],
        );

        Payment::firstOrCreate(
            ['order_id' => $rejectedOrder->id],
            [
                'user_id' => $tenant2->id,
                'amount' => 500000,
                'sender_name' => 'EO Kreatif Nusantara',
                'sender_bank' => 'BRI',
                'transferred_at' => $baseDate->toDateString(),
                'proof_path' => 'private/proofs/sample-rejected.jpg',
                'status' => PaymentStatus::Rejected,
                'note' => 'Nominal transfer tidak sesuai mutasi rekening.',
            ],
        );

        // 4. Completed order (Tenant 2)
        $completedOrder = Order::firstOrCreate(
            ['code' => 'MSB-261205-001'],
            [
                'user_id' => $tenant2->id,
                'validated_by' => $admin->id,
                'event_name' => 'Pameran Produk Lokal',
                'start_date' => $baseDate->copy()->subDays(4)->toDateString(),
                'end_date' => $baseDate->copy()->subDays(3)->toDateString(),
                'setup_date' => $baseDate->copy()->subDays(5)->toDateString(),
                'teardown_date' => $baseDate->copy()->subDays(2)->toDateString(),
                'location_address' => 'Convention Hall Kediri',
                'total_price' => 1200000,
                'status' => OrderStatus::Completed,
                'expires_at' => $baseDate->copy()->subDays(5),
                'validated_at' => $baseDate->copy()->subDays(6),
            ],
        );

        OrderItem::firstOrCreate(
            ['order_id' => $completedOrder->id, 'item_id' => $backdropStage->id],
            [
                'item_name' => $backdropStage->name,
                'qty' => 1,
                'unit_price' => $backdropStage->price_per_day,
                'rental_days' => 2,
                'subtotal' => 1200000,
            ],
        );

        Payment::firstOrCreate(
            ['order_id' => $completedOrder->id],
            [
                'user_id' => $tenant2->id,
                'amount' => 1200000,
                'sender_name' => 'EO Kreatif Nusantara',
                'sender_bank' => 'BNI',
                'transferred_at' => $baseDate->copy()->subDays(6)->toDateString(),
                'proof_path' => 'private/proofs/sample-completed.jpg',
                'status' => PaymentStatus::Valid,
            ],
        );

        Invoice::firstOrCreate(
            ['order_id' => $completedOrder->id],
            [
                'invoice_number' => 'INV-261205-001',
                'issued_date' => $baseDate->copy()->subDays(6)->toDateString(),
                'total_amount' => 1200000,
                'file_path' => null,
            ],
        );

        DeliveryNote::firstOrCreate(
            ['order_id' => $completedOrder->id],
            [
                'logistics_crew_id' => $crewAlpha?->id,
                'note_number' => 'SJ-261205-001',
                'setup_date' => $baseDate->copy()->subDays(5)->toDateString(),
                'teardown_date' => $baseDate->copy()->subDays(2)->toDateString(),
                'destination_address' => 'Convention Hall Kediri',
                'file_path' => null,
            ],
        );

        // 5. Cancelled order (Tenant 1) & 6. Expired order (Tenant 2)
        Order::firstOrCreate(
            ['code' => 'MSB-261210-001'],
            [
                'user_id' => $tenant1->id,
                'event_name' => 'Workshop Desain (Dibatalkan)',
                'start_date' => $baseDate->copy()->addDays(15)->toDateString(),
                'end_date' => $baseDate->copy()->addDays(15)->toDateString(),
                'setup_date' => $baseDate->copy()->addDays(15)->toDateString(),
                'teardown_date' => $baseDate->copy()->addDays(15)->toDateString(),
                'location_address' => 'Ruang Seminar B',
                'total_price' => 500000,
                'status' => OrderStatus::Cancelled,
                'expires_at' => Carbon::now('Asia/Jakarta')->addHours(5),
            ],
        );

        Order::firstOrCreate(
            ['code' => 'MSB-261209-001'],
            [
                'user_id' => $tenant2->id,
                'event_name' => 'Pameran Musik (Kedaluwarsa)',
                'start_date' => $baseDate->copy()->addDays(14)->toDateString(),
                'end_date' => $baseDate->copy()->addDays(14)->toDateString(),
                'setup_date' => $baseDate->copy()->addDays(14)->toDateString(),
                'teardown_date' => $baseDate->copy()->addDays(14)->toDateString(),
                'location_address' => 'Taman Kota Kediri',
                'total_price' => 500000,
                'status' => OrderStatus::Expired,
                'expires_at' => Carbon::now('Asia/Jakarta')->subHours(2),
            ],
        );
    }
}

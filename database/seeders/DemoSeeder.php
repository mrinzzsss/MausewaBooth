<?php

namespace Database\Seeders;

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
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Standalone rich demo seeder modeled after E:\pos DinusianDemoSeeder.
 *
 * Run via: php artisan db:seed --class=DemoSeeder
 *
 * Simulates multi-week rental operations in Asia/Jakarta (WIB) with full
 * referential and stock-lock integrity across all 11 application tables:
 * - Base admin, tenants, categories, items, and logistics crews
 * - Additional B2C tenants and catalog items
 * - ~24 realistic orders across all 6 statuses (past completed, upcoming approved,
 *   pending confirmation, rejected, cancelled, and expired)
 * - Stock locks enforced across setup_date..teardown_date without exceeding total_stock
 * - Reconciled financial report export logs matching valid payments per period
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::disableQueryLog();

        $this->call([
            UserSeeder::class,
            CatalogSeeder::class,
            LogisticsSeeder::class,
        ]);

        DB::transaction(function (): void {
            $this->cleanupPreviousDemoData();

            $admin = User::where('role', Role::Admin)->orderBy('id')->firstOrFail();
            $tenants = $this->seedDemoTenants();
            $items = $this->seedDemoItems();
            $crews = LogisticsCrew::orderBy('id')->get();

            $ledger = $this->loadExistingStockLedger();
            $baseDate = Carbon::now('Asia/Jakarta')->startOfDay();
            $now = Carbon::now('Asia/Jakarta');

            $scenarios = $this->buildOrderScenarios($baseDate);

            /** @var array<string, int> $dailyOrderSeq */
            $dailyOrderSeq = [];
            /** @var array<string, int> $dailyDocSeq */
            $dailyDocSeq = [];

            foreach ($scenarios as $index => $scenario) {
                $tenant = $tenants[$index % count($tenants)];
                $status = $scenario['status'];

                $startDate = $baseDate->copy()->addDays($scenario['start_offset']);
                $endDate = $startDate->copy()->addDays($scenario['duration_days'] - 1);
                $setupDate = $startDate->copy()->subDays($scenario['setup_lead']);
                $teardownDate = $endDate->copy()->addDays($scenario['teardown_lag']);
                $rentalDays = $scenario['duration_days'];

                $createdAt = $baseDate->copy()->addDays($scenario['created_offset'])->setTime(10 + ($index % 8), ($index * 7) % 60);
                if ($createdAt->greaterThan($now)) {
                    $createdAt = $now->copy()->subHours(2 + ($index % 6));
                }

                $codeDate = $createdAt->format('ymd');
                $dailyOrderSeq[$codeDate] = ($dailyOrderSeq[$codeDate] ?? 100) + 1;
                $orderCode = sprintf('MSB-%s-%03d', $codeDate, $dailyOrderSeq[$codeDate]);

                $resolvedLines = [];
                $totalPrice = 0;

                foreach ($scenario['items'] as $line) {
                    $item = $items[$line['key']];
                    $qty = $line['qty'];

                    if ($status === OrderStatus::Approved || $status === OrderStatus::Completed) {
                        $qty = $this->clampQtyToAvailableStock($ledger, $item, $setupDate, $teardownDate, $qty);
                        if ($qty < 1) {
                            continue;
                        }
                    }

                    $subtotal = $item->price_per_day * $qty * $rentalDays;
                    $totalPrice += $subtotal;
                    $resolvedLines[] = [
                        'item' => $item,
                        'qty' => $qty,
                        'subtotal' => $subtotal,
                    ];
                }

                if ($resolvedLines === []) {
                    continue;
                }

                $isValidated = in_array($status, [OrderStatus::Approved, OrderStatus::Rejected, OrderStatus::Completed], true);
                $validatedAt = $isValidated ? $createdAt->copy()->addHours(3) : null;
                $expiresAt = $status === OrderStatus::Expired
                    ? $now->copy()->subHours(4 + ($index % 12))
                    : ($status === OrderStatus::PendingConfirmation
                        ? $now->copy()->addHours($scenario['expires_in_hours'] ?? 18)
                        : $createdAt->copy()->addHours(24));

                $order = new Order;
                $order->forceFill([
                    'user_id' => $tenant->id,
                    'validated_by' => $isValidated ? $admin->id : null,
                    'code' => $orderCode,
                    'event_name' => $scenario['event_name'],
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'setup_date' => $setupDate->toDateString(),
                    'teardown_date' => $teardownDate->toDateString(),
                    'location_address' => $scenario['location_address'],
                    'total_price' => $totalPrice,
                    'status' => $status,
                    'rejection_reason' => $scenario['rejection_reason'] ?? null,
                    'expires_at' => $expiresAt,
                    'validated_at' => $validatedAt,
                    'created_at' => $createdAt,
                    'updated_at' => $validatedAt ?? $createdAt,
                ]);
                $order->save();

                foreach ($resolvedLines as $line) {
                    /** @var Item $item */
                    $item = $line['item'];

                    OrderItem::create([
                        'order_id' => $order->id,
                        'item_id' => $item->id,
                        'item_name' => $item->name,
                        'qty' => $line['qty'],
                        'unit_price' => $item->price_per_day,
                        'rental_days' => $rentalDays,
                        'subtotal' => $line['subtotal'],
                    ]);

                    if ($status === OrderStatus::Approved || $status === OrderStatus::Completed) {
                        for ($date = $setupDate->copy(); $date->lte($teardownDate); $date->addDay()) {
                            $dateStr = $date->toDateString();
                            StockLock::create([
                                'order_id' => $order->id,
                                'item_id' => $item->id,
                                'lock_date' => $dateStr,
                                'locked_qty' => $line['qty'],
                            ]);
                            $ledger[$item->id][$dateStr] = ($ledger[$item->id][$dateStr] ?? 0) + $line['qty'];
                        }
                    }
                }

                $paymentStatus = match ($status) {
                    OrderStatus::Approved, OrderStatus::Completed => PaymentStatus::Valid,
                    OrderStatus::Rejected => PaymentStatus::Rejected,
                    default => PaymentStatus::Pending,
                };

                $banks = ['BCA', 'Mandiri', 'BRI', 'BNI'];
                $payment = new Payment;
                $payment->forceFill([
                    'order_id' => $order->id,
                    'user_id' => $tenant->id,
                    'amount' => $totalPrice,
                    'sender_name' => $tenant->name,
                    'sender_bank' => $banks[$index % count($banks)],
                    'transferred_at' => $createdAt->toDateString(),
                    'proof_path' => sprintf('private/proofs/demo-%s.jpg', strtolower($orderCode)),
                    'status' => $paymentStatus,
                    'note' => $scenario['rejection_reason'] ?? null,
                    'created_at' => $createdAt,
                    'updated_at' => $validatedAt ?? $createdAt,
                ]);
                $payment->save();

                if ($status === OrderStatus::Approved || $status === OrderStatus::Completed) {
                    $docDate = $validatedAt->format('ymd');
                    $dailyDocSeq[$docDate] = ($dailyDocSeq[$docDate] ?? 100) + 1;
                    $seq = $dailyDocSeq[$docDate];

                    Invoice::create([
                        'order_id' => $order->id,
                        'invoice_number' => sprintf('INV-%s-%03d', $docDate, $seq),
                        'issued_date' => $validatedAt->toDateString(),
                        'total_amount' => $totalPrice,
                        'file_path' => null,
                    ]);

                    $assignCrew = $status === OrderStatus::Completed || ($scenario['assign_crew'] ?? false);
                    $crew = ($assignCrew && $crews->isNotEmpty())
                        ? $crews[$index % $crews->count()]
                        : null;

                    DeliveryNote::create([
                        'order_id' => $order->id,
                        'logistics_crew_id' => $crew?->id,
                        'note_number' => sprintf('SJ-%s-%03d', $docDate, $seq),
                        'setup_date' => $setupDate->toDateString(),
                        'teardown_date' => $teardownDate->toDateString(),
                        'destination_address' => $scenario['location_address'],
                        'file_path' => null,
                    ]);
                }
            }

            $this->seedDemoFinancialReports($admin, $baseDate);
        });
    }

    /**
     * Remove previously seeded demo records in safe foreign-key order for idempotency.
     */
    private function cleanupPreviousDemoData(): void
    {
        $demoOrderIds = Order::where('code', 'like', 'MSB-______-1__')->pluck('id');

        if ($demoOrderIds->isNotEmpty()) {
            DeliveryNote::whereIn('order_id', $demoOrderIds)->delete();
            Invoice::whereIn('order_id', $demoOrderIds)->delete();
            Payment::whereIn('order_id', $demoOrderIds)->delete();
            StockLock::whereIn('order_id', $demoOrderIds)->delete();
            OrderItem::whereIn('order_id', $demoOrderIds)->delete();
            Order::whereIn('id', $demoOrderIds)->delete();
        }

        FinancialReport::where('file_path', 'like', 'private/reports/demo-%')->delete();
    }

    /**
     * Ensure base and additional demo tenant accounts exist.
     *
     * @return array<int, User>
     */
    private function seedDemoTenants(): array
    {
        $extraTenants = [
            [
                'email' => 'hima.mausewabooth@gmail.com',
                'name' => 'Himpunan Mahasiswa Informatika',
                'phone' => '081200000013',
            ],
            [
                'email' => 'wo.harmoni@gmail.com',
                'name' => 'WO Harmoni Kediri',
                'phone' => '081200000014',
            ],
            [
                'email' => 'umkm.kediri@gmail.com',
                'name' => 'Paguyuban UMKM Kediri',
                'phone' => '081200000015',
            ],
        ];

        foreach ($extraTenants as $data) {
            $tenant = User::firstOrNew(['email' => $data['email']]);
            $tenant->fill([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'password' => Hash::make('password'),
            ]);
            $tenant->role = Role::Tenant;
            $tenant->save();
        }

        return User::where('role', Role::Tenant)->orderBy('id')->get()->all();
    }

    /**
     * Ensure additional demo items exist and return a keyed lookup map.
     *
     * @return array<string, Item>
     */
    private function seedDemoItems(): array
    {
        $booth = Category::where('name', 'Booth')->firstOrFail();
        $backdrop = Category::where('name', 'Backdrop')->firstOrFail();
        $accessories = Category::where('name', 'Aksesoris Event')->firstOrFail();

        $extraItems = [
            [
                'category_id' => $booth->id,
                'name' => 'Booth Kayu Rustic 2x2',
                'description' => 'Booth pameran rangka kayu jati belanda bernuansa natural untuk bazar kopi dan craft.',
                'price_per_day' => 650000,
                'total_stock' => 4,
                'is_active' => true,
            ],
            [
                'category_id' => $backdrop->id,
                'name' => 'Backdrop Flower Wall 3x2',
                'description' => 'Backdrop dekorasi bunga artifisial ukuran 3x2 meter untuk resepsi dan wisuda.',
                'price_per_day' => 850000,
                'total_stock' => 3,
                'is_active' => true,
            ],
            [
                'category_id' => $accessories->id,
                'name' => 'Standing Banner Roll-Up',
                'description' => 'Tiang standing banner aluminium ukuran 80x200 cm siap pasang.',
                'price_per_day' => 75000,
                'total_stock' => 12,
                'is_active' => true,
            ],
        ];

        foreach ($extraItems as $itemData) {
            Item::updateOrCreate(['name' => $itemData['name']], $itemData);
        }

        return [
            'booth_std' => Item::where('name', 'Booth Standar 2x2')->firstOrFail(),
            'booth_prem' => Item::where('name', 'Booth Premium 3x3')->firstOrFail(),
            'booth_corner' => Item::where('name', 'Booth Pojok Custom 2x3')->firstOrFail(),
            'booth_rustic' => Item::where('name', 'Booth Kayu Rustic 2x2')->firstOrFail(),
            'backdrop_stage' => Item::where('name', 'Backdrop Panggung 3x2')->firstOrFail(),
            'backdrop_photo' => Item::where('name', 'Backdrop Photobooth 2x2')->firstOrFail(),
            'backdrop_flower' => Item::where('name', 'Backdrop Flower Wall 3x2')->firstOrFail(),
            'reg_table' => Item::where('name', 'Meja Registrasi Lipat')->firstOrFail(),
            'banner' => Item::where('name', 'Standing Banner Roll-Up')->firstOrFail(),
        ];
    }

    /**
     * Load existing stock locks so demo orders never exceed physical stock on any date.
     *
     * @return array<int, array<string, int>>
     */
    private function loadExistingStockLedger(): array
    {
        $ledger = [];

        StockLock::query()
            ->select('item_id', 'lock_date', DB::raw('SUM(locked_qty) as total_locked'))
            ->groupBy('item_id', 'lock_date')
            ->get()
            ->each(function (StockLock $row) use (&$ledger): void {
                $ledger[$row->item_id][$row->lock_date->toDateString()] = (int) $row->getAttribute('total_locked');
            });

        return $ledger;
    }

    /**
     * Clamp requested quantity so total locked stock never exceeds item.total_stock across setup..teardown.
     *
     * @param  array<int, array<string, int>>  $ledger
     */
    private function clampQtyToAvailableStock(
        array $ledger,
        Item $item,
        Carbon $setupDate,
        Carbon $teardownDate,
        int $requestedQty,
    ): int {
        $minRemaining = $item->total_stock;

        for ($date = $setupDate->copy(); $date->lte($teardownDate); $date->addDay()) {
            $alreadyLocked = $ledger[$item->id][$date->toDateString()] ?? 0;
            $minRemaining = min($minRemaining, $item->total_stock - $alreadyLocked);
        }

        return max(0, min($requestedQty, $minRemaining));
    }

    /**
     * Seed reconciled demo financial report export logs for previous and current months.
     */
    private function seedDemoFinancialReports(User $admin, Carbon $baseDate): void
    {
        $prevMonthStart = $baseDate->copy()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = $baseDate->copy()->subMonthNoOverflow()->endOfMonth();
        $currMonthStart = $baseDate->copy()->startOfMonth();
        $currMonthEnd = $baseDate->copy()->endOfMonth();

        $periods = [
            [
                'start' => $prevMonthStart,
                'end' => $prevMonthEnd,
                'format' => ReportFormat::Pdf,
                'file_path' => sprintf('private/reports/demo-laporan-%s.pdf', $prevMonthStart->format('Y-m')),
            ],
            [
                'start' => $prevMonthStart,
                'end' => $prevMonthEnd,
                'format' => ReportFormat::Xlsx,
                'file_path' => sprintf('private/reports/demo-laporan-%s.xlsx', $prevMonthStart->format('Y-m')),
            ],
            [
                'start' => $currMonthStart,
                'end' => $currMonthEnd,
                'format' => ReportFormat::Pdf,
                'file_path' => sprintf('private/reports/demo-laporan-%s.pdf', $currMonthStart->format('Y-m')),
            ],
        ];

        foreach ($periods as $period) {
            $validPayments = Payment::where('status', PaymentStatus::Valid)
                ->whereBetween('transferred_at', [$period['start']->toDateString(), $period['end']->toDateString()])
                ->get();

            FinancialReport::updateOrCreate(
                ['file_path' => $period['file_path']],
                [
                    'created_by' => $admin->id,
                    'period_start' => $period['start']->toDateString(),
                    'period_end' => $period['end']->toDateString(),
                    'total_revenue' => (int) $validPayments->sum('amount'),
                    'transaction_count' => $validPayments->count(),
                    'format' => $period['format'],
                ],
            );
        }
    }

    /**
     * Return deterministic order scenarios spanning past 45 days through next 21 days.
     *
     * @return array<int, array{
     *     status: OrderStatus,
     *     event_name: string,
     *     location_address: string,
     *     start_offset: int,
     *     duration_days: int,
     *     setup_lead: int,
     *     teardown_lag: int,
     *     created_offset: int,
     *     items: array<int, array{key: string, qty: int}>,
     *     assign_crew?: bool,
     *     rejection_reason?: string,
     *     expires_in_hours?: int
     * }>
     */
    private function buildOrderScenarios(Carbon $baseDate): array
    {
        return [
            // --- Past Completed Orders (previous month & earlier this month) ---
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Expo Pendidikan Kediri',
                'location_address' => 'GOR Jayabaya, Kota Kediri',
                'start_offset' => -38,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -44,
                'items' => [
                    ['key' => 'booth_std', 'qty' => 3],
                    ['key' => 'reg_table', 'qty' => 3],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Resepsi Pernikahan Laras & Bagas',
                'location_address' => 'Hotel Grand Surya, Jl. Dhoho, Kediri',
                'start_offset' => -34,
                'duration_days' => 1,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -40,
                'items' => [
                    ['key' => 'backdrop_flower', 'qty' => 1],
                    ['key' => 'backdrop_photo', 'qty' => 1],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Bazar Kopi & Kreatif Nusantara',
                'location_address' => 'Taman Sekartaji, Kota Kediri',
                'start_offset' => -29,
                'duration_days' => 3,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -35,
                'items' => [
                    ['key' => 'booth_rustic', 'qty' => 2],
                    ['key' => 'banner', 'qty' => 4],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Job Fair Kampus Terpadu',
                'location_address' => 'Auditorium Kampus Utama, Kediri',
                'start_offset' => -25,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -31,
                'items' => [
                    ['key' => 'booth_prem', 'qty' => 2],
                    ['key' => 'reg_table', 'qty' => 4],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Launching Produk Skincare Lokal',
                'location_address' => 'Kediri Town Square Atrium Lt. 1',
                'start_offset' => -21,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -27,
                'items' => [
                    ['key' => 'booth_corner', 'qty' => 1],
                    ['key' => 'backdrop_stage', 'qty' => 1],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Wisuda Fakultas Teknik',
                'location_address' => 'Convention Hall Simpang Lima Gumul, Kediri',
                'start_offset' => -18,
                'duration_days' => 1,
                'setup_lead' => 1,
                'teardown_lag' => 0,
                'created_offset' => -24,
                'items' => [
                    ['key' => 'backdrop_photo', 'qty' => 2],
                    ['key' => 'backdrop_flower', 'qty' => 1],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Pekan Kuliner & UMKM Jawa Timur',
                'location_address' => 'Alun-Alun Kota Kediri',
                'start_offset' => -14,
                'duration_days' => 3,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -20,
                'items' => [
                    ['key' => 'booth_std', 'qty' => 4],
                    ['key' => 'booth_rustic', 'qty' => 2],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Seminar Kewirausahaan Muda',
                'location_address' => 'Ballroom Hotel Lotus Garden, Kediri',
                'start_offset' => -11,
                'duration_days' => 1,
                'setup_lead' => 1,
                'teardown_lag' => 0,
                'created_offset' => -16,
                'items' => [
                    ['key' => 'backdrop_stage', 'qty' => 1],
                    ['key' => 'reg_table', 'qty' => 2],
                    ['key' => 'banner', 'qty' => 2],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Pameran Otomotif Akhir Pekan',
                'location_address' => 'Lapangan Brawijaya, Kediri',
                'start_offset' => -8,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -13,
                'items' => [
                    ['key' => 'booth_prem', 'qty' => 2],
                    ['key' => 'booth_corner', 'qty' => 1],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Festival Literasi Pelajar',
                'location_address' => 'Perpustakaan Daerah Kota Kediri',
                'start_offset' => -6,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 0,
                'created_offset' => -10,
                'items' => [
                    ['key' => 'booth_std', 'qty' => 2],
                    ['key' => 'backdrop_photo', 'qty' => 1],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Gathering Mitra Perbankan',
                'location_address' => 'Hotel Merdeka Kediri',
                'start_offset' => -4,
                'duration_days' => 1,
                'setup_lead' => 0,
                'teardown_lag' => 0,
                'created_offset' => -7,
                'items' => [
                    ['key' => 'backdrop_stage', 'qty' => 1],
                    ['key' => 'banner', 'qty' => 3],
                ],
            ],
            [
                'status' => OrderStatus::Completed,
                'event_name' => 'Bazar Amal Komunitas',
                'location_address' => 'Taman Brantas, Kediri',
                'start_offset' => -2,
                'duration_days' => 1,
                'setup_lead' => 1,
                'teardown_lag' => 0,
                'created_offset' => -5,
                'items' => [
                    ['key' => 'booth_rustic', 'qty' => 2],
                    ['key' => 'reg_table', 'qty' => 2],
                ],
            ],

            // --- Upcoming Approved Orders (active calendar stock locks) ---
            [
                'status' => OrderStatus::Approved,
                'event_name' => 'Tech & Startup Showcase Kediri',
                'location_address' => 'Gedung Bagawanta Bhari, Kediri',
                'start_offset' => 2,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -2,
                'assign_crew' => true,
                'items' => [
                    ['key' => 'booth_prem', 'qty' => 2],
                    ['key' => 'backdrop_stage', 'qty' => 1],
                    ['key' => 'reg_table', 'qty' => 2],
                ],
            ],
            [
                'status' => OrderStatus::Approved,
                'event_name' => 'Pameran Craft & Batik Lokal',
                'location_address' => 'Kediri Mall Atrium Utama',
                'start_offset' => 3,
                'duration_days' => 3,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -1,
                'assign_crew' => true,
                'items' => [
                    ['key' => 'booth_rustic', 'qty' => 3],
                    ['key' => 'banner', 'qty' => 4],
                ],
            ],
            [
                'status' => OrderStatus::Approved,
                'event_name' => 'Wedding Fair Akhir Tahun',
                'location_address' => 'Grand Panglima Ballroom, Kediri',
                'start_offset' => 7,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -1,
                'assign_crew' => false,
                'items' => [
                    ['key' => 'backdrop_flower', 'qty' => 2],
                    ['key' => 'backdrop_photo', 'qty' => 2],
                ],
            ],
            [
                'status' => OrderStatus::Approved,
                'event_name' => 'Expo Beasiswa Internasional',
                'location_address' => 'Aula Utama Kampus, Kediri',
                'start_offset' => 12,
                'duration_days' => 1,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => 0,
                'assign_crew' => false,
                'items' => [
                    ['key' => 'booth_std', 'qty' => 4],
                    ['key' => 'reg_table', 'qty' => 4],
                ],
            ],
            [
                'status' => OrderStatus::Approved,
                'event_name' => 'Festival Akhir Tahun UMKM',
                'location_address' => 'Simpang Lima Gumul, Kabupaten Kediri',
                'start_offset' => 16,
                'duration_days' => 3,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => 0,
                'assign_crew' => true,
                'items' => [
                    ['key' => 'booth_std', 'qty' => 3],
                    ['key' => 'booth_corner', 'qty' => 2],
                    ['key' => 'backdrop_stage', 'qty' => 1],
                ],
            ],

            // --- Pending Confirmation Orders (ready for Admin/Owner validation) ---
            [
                'status' => OrderStatus::PendingConfirmation,
                'event_name' => 'Bazar Kuliner Mahasiswa',
                'location_address' => 'Halaman Parkir Timur Kampus, Kediri',
                'start_offset' => 6,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => 0,
                'expires_in_hours' => 19,
                'items' => [
                    ['key' => 'booth_std', 'qty' => 2],
                    ['key' => 'reg_table', 'qty' => 2],
                ],
            ],
            [
                'status' => OrderStatus::PendingConfirmation,
                'event_name' => 'Acara Pengukuhan Alumni',
                'location_address' => 'Hotel Insumo Palace, Kediri',
                'start_offset' => 9,
                'duration_days' => 1,
                'setup_lead' => 1,
                'teardown_lag' => 0,
                'created_offset' => 0,
                'expires_in_hours' => 6,
                'items' => [
                    ['key' => 'backdrop_flower', 'qty' => 1],
                    ['key' => 'banner', 'qty' => 2],
                ],
            ],
            [
                'status' => OrderStatus::PendingConfirmation,
                'event_name' => 'Pameran Fotografi Komunitas',
                'location_address' => 'Galeri Seni Kota Kediri',
                'start_offset' => 14,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => 0,
                'expires_in_hours' => 22,
                'items' => [
                    ['key' => 'booth_corner', 'qty' => 1],
                    ['key' => 'backdrop_photo', 'qty' => 2],
                ],
            ],

            // --- Rejected, Cancelled, Expired Orders ---
            [
                'status' => OrderStatus::Rejected,
                'event_name' => 'Pop-Up Market Weekend',
                'location_address' => 'Jl. Soekarno Hatta No. 18, Kediri',
                'start_offset' => 8,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -1,
                'rejection_reason' => 'Foto bukti transfer buram dan nominal tidak terlihat jelas.',
                'items' => [
                    ['key' => 'booth_rustic', 'qty' => 2],
                ],
            ],
            [
                'status' => OrderStatus::Rejected,
                'event_name' => 'Konser Akustik Kampus',
                'location_address' => 'Lapangan Basket Kampus, Kediri',
                'start_offset' => 4,
                'duration_days' => 1,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -2,
                'rejection_reason' => 'Transfer belum masuk ke rekening mutasi hingga batas verifikasi.',
                'items' => [
                    ['key' => 'backdrop_stage', 'qty' => 2],
                ],
            ],
            [
                'status' => OrderStatus::Cancelled,
                'event_name' => 'Seminar Nasional (Jadwal Ditunda)',
                'location_address' => 'Gedung Serbaguna Pemkot Kediri',
                'start_offset' => 18,
                'duration_days' => 1,
                'setup_lead' => 1,
                'teardown_lag' => 0,
                'created_offset' => -3,
                'items' => [
                    ['key' => 'backdrop_stage', 'qty' => 1],
                    ['key' => 'reg_table', 'qty' => 2],
                ],
            ],
            [
                'status' => OrderStatus::Expired,
                'event_name' => 'Bazar Akhir Bulan (Melewati 24 Jam)',
                'location_address' => 'Halaman Balai Kota Kediri',
                'start_offset' => 15,
                'duration_days' => 2,
                'setup_lead' => 1,
                'teardown_lag' => 1,
                'created_offset' => -4,
                'items' => [
                    ['key' => 'booth_std', 'qty' => 2],
                ],
            ],
        ];
    }
}

<?php

namespace App\Services\Report;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/**
 * Aggregates dashboard operational metrics directly from orders and payments (FR-21).
 *
 * Revenue is strictly calculated from payments with status `valid` (W1 contract in docs/TASKS.md).
 * All date grouping uses Asia/Jakarta (WIB) per NFR-09.
 */
class ReportService
{
    private const BUSINESS_TIMEZONE = 'Asia/Jakarta';

    private const CHART_DAYS = 14;

    private const RECENT_ORDERS_LIMIT = 5;

    /**
     * Build the complete summary payload for the Admin/Owner dashboard.
     *
     * @return array{
     *     summary: array{
     *         total_orders: int,
     *         total_revenue: int,
     *         valid_payments_count: int,
     *         pending_revenue: int,
     *         pending_payments_count: int,
     *         active_items_count: int,
     *     },
     *     status_counts: list<array{
     *         status: string,
     *         label: string,
     *         count: int,
     *     }>,
     *     transaction_chart: list<array{
     *         date: string,
     *         label: string,
     *         orders_count: int,
     *         revenue: int,
     *     }>,
     *     recent_orders: list<array{
     *         id: int,
     *         code: string,
     *         event_name: string,
     *         tenant_name: string,
     *         total_price: int,
     *         status: string,
     *         created_at_label: string,
     *     }>,
     * }
     */
    public function getDashboardSummary(?CarbonImmutable $now = null): array
    {
        $todayWib = ($now ?? CarbonImmutable::now(self::BUSINESS_TIMEZONE))
            ->setTimezone(self::BUSINESS_TIMEZONE)
            ->startOfDay();

        $rawStatusCounts = Order::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statusCounts = [];
        $totalOrders = 0;

        foreach (OrderStatus::cases() as $status) {
            $count = (int) ($rawStatusCounts[$status->value] ?? 0);
            $totalOrders += $count;

            $statusCounts[] = [
                'status' => $status->value,
                'label' => __('admin.dashboard.statuses.'.$status->value),
                'count' => $count,
            ];
        }

        $validPaymentsQuery = Payment::query()->where('status', PaymentStatus::Valid);
        $pendingPaymentsQuery = Payment::query()->where('status', PaymentStatus::Pending);

        $totalRevenue = (int) $validPaymentsQuery->sum('amount');
        $validPaymentsCount = $validPaymentsQuery->count();
        $pendingRevenue = (int) $pendingPaymentsQuery->sum('amount');
        $pendingPaymentsCount = $pendingPaymentsQuery->count();
        $activeItemsCount = Item::query()->where('is_active', true)->count();

        return [
            'summary' => [
                'total_orders' => $totalOrders,
                'total_revenue' => $totalRevenue,
                'valid_payments_count' => $validPaymentsCount,
                'pending_revenue' => $pendingRevenue,
                'pending_payments_count' => $pendingPaymentsCount,
                'active_items_count' => $activeItemsCount,
            ],
            'status_counts' => $statusCounts,
            'transaction_chart' => $this->buildTransactionChart($todayWib),
            'recent_orders' => $this->getRecentOrders(),
        ];
    }

    /**
     * Build a 14-day WIB daily series of order counts and valid payment revenue.
     *
     * @return list<array{
     *     date: string,
     *     label: string,
     *     orders_count: int,
     *     revenue: int,
     * }>
     */
    private function buildTransactionChart(CarbonImmutable $todayWib): array
    {
        $startWib = $todayWib->subDays(self::CHART_DAYS - 1);
        $endWib = $todayWib->endOfDay();

        $ordersByDate = Order::query()
            ->whereBetween('created_at', [$startWib->utc(), $endWib->utc()])
            ->get(['created_at'])
            ->groupBy(function (Order $order): string {
                /** @var Carbon $createdAt */
                $createdAt = $order->created_at;

                return CarbonImmutable::instance($createdAt)
                    ->setTimezone(self::BUSINESS_TIMEZONE)
                    ->toDateString();
            });

        $revenueByDate = Payment::query()
            ->where('status', PaymentStatus::Valid)
            ->whereDate('transferred_at', '>=', $startWib->toDateString())
            ->whereDate('transferred_at', '<=', $todayWib->toDateString())
            ->get(['transferred_at', 'amount'])
            ->groupBy(fn (Payment $payment): string => $payment->transferred_at->toDateString())
            ->map(fn ($payments): int => (int) $payments->sum('amount'));

        $series = [];

        for ($offset = 0; $offset < self::CHART_DAYS; $offset++) {
            $day = $startWib->addDays($offset);
            $dateKey = $day->toDateString();

            $series[] = [
                'date' => $dateKey,
                'label' => $day->format('d/m'),
                'orders_count' => $ordersByDate->get($dateKey)?->count() ?? 0,
                'revenue' => (int) ($revenueByDate->get($dateKey) ?? 0),
            ];
        }

        return $series;
    }

    /**
     * Fetch the latest orders with whitelisted attributes for the dashboard table.
     *
     * @return list<array{
     *     id: int,
     *     code: string,
     *     event_name: string,
     *     tenant_name: string,
     *     total_price: int,
     *     status: string,
     *     created_at_label: string,
     * }>
     */
    private function getRecentOrders(): array
    {
        return array_values(
            Order::query()
                ->with('user:id,name')
                ->latest('created_at')
                ->limit(self::RECENT_ORDERS_LIMIT)
                ->get()
                ->map(function (Order $order): array {
                    /** @var Carbon|null $createdAt */
                    $createdAt = $order->created_at;

                    return [
                        'id' => $order->id,
                        'code' => $order->code,
                        'event_name' => $order->event_name,
                        'tenant_name' => $order->user->name ?? '-',
                        'total_price' => (int) $order->total_price,
                        'status' => $order->status->value,
                        'created_at_label' => $createdAt !== null
                            ? CarbonImmutable::instance($createdAt)
                                ->setTimezone(self::BUSINESS_TIMEZONE)
                                ->format('d M Y, H:i')
                            : '-',
                    ];
                })
                ->all()
        );
    }
}

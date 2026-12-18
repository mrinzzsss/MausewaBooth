<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Enums\ReportFormat;
use App\Enums\Role;
use App\Models\FinancialReport;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ReportSeeder extends Seeder
{
    /**
     * Seed sample financial report export logs reconciled against valid payments.
     */
    public function run(): void
    {
        $admin = User::where('role', Role::Admin)->orderBy('id')->firstOrFail();

        $periodStart = Carbon::now('Asia/Jakarta')->startOfMonth();
        $periodEnd = Carbon::now('Asia/Jakarta')->endOfMonth();

        $validPayments = Payment::where('status', PaymentStatus::Valid)
            ->whereBetween('transferred_at', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->get();

        $totalRevenue = (int) $validPayments->sum('amount');
        $transactionCount = $validPayments->count();

        FinancialReport::updateOrCreate(
            ['file_path' => 'private/reports/sample-financial-report.pdf'],
            [
                'created_by' => $admin->id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'total_revenue' => $totalRevenue,
                'transaction_count' => $transactionCount,
                'format' => ReportFormat::Pdf,
            ],
        );

        FinancialReport::updateOrCreate(
            ['file_path' => 'private/reports/sample-financial-report.xlsx'],
            [
                'created_by' => $admin->id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'total_revenue' => $totalRevenue,
                'transaction_count' => $transactionCount,
                'format' => ReportFormat::Xlsx,
            ],
        );
    }
}

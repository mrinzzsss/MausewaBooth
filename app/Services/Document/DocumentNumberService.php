<?php

namespace App\Services\Document;

use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Generates unique daily sequential document numbers in Asia/Jakarta (WIB) (FR-19).
 *
 * Formats:
 * - Orders: MSB-YYMMDD-NNN
 * - Invoices: INV-YYMMDD-NNN
 * - Delivery Notes: SJ-YYMMDD-NNN
 */
class DocumentNumberService
{
    private const BUSINESS_TIMEZONE = 'Asia/Jakarta';

    /**
     * Generate a unique daily sequential order code in WIB: MSB-YYMMDD-NNN.
     */
    public function generateOrderCode(?CarbonInterface $now = null): string
    {
        return $this->nextSequentialCode(
            prefix: 'MSB',
            table: Order::class,
            column: 'code',
            now: $now,
        );
    }

    /**
     * Generate a unique daily sequential invoice number in WIB: INV-YYMMDD-NNN.
     */
    public function generateInvoiceNumber(?CarbonInterface $now = null): string
    {
        return $this->nextSequentialCode(
            prefix: 'INV',
            table: Invoice::class,
            column: 'invoice_number',
            now: $now,
        );
    }

    /**
     * Generate a unique daily sequential delivery note number in WIB: SJ-YYMMDD-NNN.
     */
    public function generateDeliveryNoteNumber(?CarbonInterface $now = null): string
    {
        return $this->nextSequentialCode(
            prefix: 'SJ',
            table: DeliveryNote::class,
            column: 'note_number',
            now: $now,
        );
    }

    /**
     * @param  class-string<Order|Invoice|DeliveryNote>  $table
     */
    private function nextSequentialCode(
        string $prefix,
        string $table,
        string $column,
        ?CarbonInterface $now = null,
    ): string {
        $timestamp = $now !== null
            ? CarbonImmutable::instance($now)->setTimezone(self::BUSINESS_TIMEZONE)
            : CarbonImmutable::now(self::BUSINESS_TIMEZONE);

        $datePrefix = $prefix.'-'.$timestamp->format('ymd').'-';

        return DB::transaction(function () use ($table, $column, $datePrefix): string {
            /** @var string|null $latestCode */
            $latestCode = $table::query()
                ->where($column, 'like', $datePrefix.'%')
                ->orderByDesc($column)
                ->lockForUpdate()
                ->value($column);

            $nextSequence = 1;

            if ($latestCode !== null) {
                $suffix = substr($latestCode, strlen($datePrefix));
                $nextSequence = ((int) $suffix) + 1;
            }

            return $datePrefix.str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
        });
    }
}

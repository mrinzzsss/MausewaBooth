<?php

namespace App\Services\Order;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\OrderValidationException;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use App\Services\Document\DocumentNumberService;
use App\Services\Document\DocumentService;
use App\Services\Stock\StockLockService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Handles Admin/Owner order listing, approval (atomic stock locking + document issuance),
 * and rejection with mandatory reason (FR-13, FR-14, FR-15, NFR-07).
 */
class OrderValidationService
{
    private const BUSINESS_TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        private readonly StockLockService $stockLockService,
        private readonly DocumentNumberService $documentNumberService,
        private readonly DocumentService $documentService,
    ) {}

    /**
     * List all orders for Admin/Owner with optional status filtering (FR-13).
     *
     * @return LengthAwarePaginator<int, Order>
     */
    public function listOrders(?string $status = null, int $perPage = 15): LengthAwarePaginator
    {
        $query = Order::query()
            ->with(['user:id,name,email,phone', 'payment', 'invoice', 'deliveryNote'])
            ->latest('created_at');

        if ($status !== null && $status !== '' && OrderStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Approve a pending order atomically: lock stock, update order & payment, and issue invoice + delivery note (FR-14).
     *
     * PDF rendering runs outside the transaction so PDF failure never rolls back approval (FR-17, FR-18).
     *
     * @throws InsufficientStockException
     * @throws OrderValidationException
     */
    public function approve(User $admin, Order $order): Order
    {
        if ($admin->role !== Role::Admin) {
            throw new OrderValidationException(__('admin.orders.errors.unauthorized'));
        }

        $now = CarbonImmutable::now(self::BUSINESS_TIMEZONE);

        /** @var array{order: Order, invoice: Invoice, delivery_note: DeliveryNote} $result */
        $result = DB::transaction(function () use ($admin, $order, $now): array {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with(['items', 'payment'])
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->status !== OrderStatus::PendingConfirmation) {
                throw new OrderValidationException(__('admin.orders.errors.not_pending'));
            }

            if ($now->gt($lockedOrder->expires_at->setTimezone(self::BUSINESS_TIMEZONE))) {
                throw new OrderValidationException(__('admin.orders.errors.expired'));
            }

            $this->stockLockService->lockForOrder($lockedOrder);

            $lockedOrder->forceFill([
                'status' => OrderStatus::Approved,
                'validated_by' => $admin->id,
                'validated_at' => $now,
            ])->save();

            if ($lockedOrder->payment !== null) {
                $lockedOrder->payment->forceFill([
                    'status' => PaymentStatus::Valid,
                ])->save();
            }

            $invoice = Invoice::create([
                'order_id' => $lockedOrder->id,
                'invoice_number' => $this->documentNumberService->generateInvoiceNumber($now),
                'issued_date' => $now->toDateString(),
                'total_amount' => (int) $lockedOrder->total_price,
                'file_path' => null,
            ]);

            $deliveryNote = DeliveryNote::create([
                'order_id' => $lockedOrder->id,
                'logistics_crew_id' => null,
                'note_number' => $this->documentNumberService->generateDeliveryNoteNumber($now),
                'setup_date' => $lockedOrder->setup_date->toDateString(),
                'teardown_date' => $lockedOrder->teardown_date->toDateString(),
                'destination_address' => $lockedOrder->location_address,
                'file_path' => null,
            ]);

            return [
                'order' => $lockedOrder,
                'invoice' => $invoice,
                'delivery_note' => $deliveryNote,
            ];
        });

        try {
            $this->documentService->generateInvoicePdf($result['invoice']);
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            $this->documentService->generateDeliveryNotePdf($result['delivery_note']);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $result['order']->fresh(['user', 'items', 'payment', 'invoice', 'deliveryNote']) ?? $result['order'];
    }

    /**
     * Reject a pending order with a mandatory reason (FR-15, BR-07).
     *
     * @throws OrderValidationException
     */
    public function reject(User $admin, Order $order, string $reason): Order
    {
        if ($admin->role !== Role::Admin) {
            throw new OrderValidationException(__('admin.orders.errors.unauthorized'));
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new OrderValidationException(__('admin.orders.validation.rejection_reason_required'));
        }

        $now = CarbonImmutable::now(self::BUSINESS_TIMEZONE);

        return DB::transaction(function () use ($admin, $order, $trimmedReason, $now): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with('payment')
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->status !== OrderStatus::PendingConfirmation) {
                throw new OrderValidationException(__('admin.orders.errors.not_pending'));
            }

            $lockedOrder->forceFill([
                'status' => OrderStatus::Rejected,
                'rejection_reason' => $trimmedReason,
                'validated_by' => $admin->id,
                'validated_at' => $now,
            ])->save();

            if ($lockedOrder->payment !== null) {
                $lockedOrder->payment->forceFill([
                    'status' => PaymentStatus::Rejected,
                    'note' => $trimmedReason,
                ])->save();
            }

            return $lockedOrder->fresh(['user', 'items', 'payment', 'invoice', 'deliveryNote']) ?? $lockedOrder;
        });
    }
}

<?php

namespace App\Services\Order;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Handles manual bank transfer proof uploads stored on the private disk (FR-09, BR-01, NFR-06).
 */
class PaymentService
{
    public const PROOF_DISK = 'local';

    /**
     * Store a single transfer proof for an order and create a pending Payment record.
     *
     * @param  array{
     *     amount: int,
     *     sender_name: string,
     *     sender_bank: string,
     *     transferred_at: string,
     * }  $data
     *
     * @throws ValidationException
     */
    public function uploadProof(
        User $tenant,
        Order $order,
        array $data,
        UploadedFile $proof,
    ): Payment {
        if ($tenant->role !== Role::Tenant || $order->user_id !== $tenant->id) {
            throw new InvalidArgumentException('Only the owning tenant can upload payment proof.');
        }

        if ($order->status !== OrderStatus::PendingConfirmation) {
            throw ValidationException::withMessages([
                'proof' => __('order.validation.order_not_pending'),
            ]);
        }

        if ($order->payment()->exists()) {
            throw ValidationException::withMessages([
                'proof' => __('order.validation.payment_already_exists'),
            ]);
        }

        if ((int) $data['amount'] !== (int) $order->total_price) {
            throw ValidationException::withMessages([
                'amount' => __('order.validation.amount_mismatch'),
            ]);
        }

        $storedPath = $proof->store('payment-proofs/'.$order->id, self::PROOF_DISK);

        if ($storedPath === false) {
            throw new InvalidArgumentException('Failed to store transfer proof file.');
        }

        try {
            return DB::transaction(function () use ($tenant, $order, $data, $storedPath): Payment {
                return Payment::query()->create([
                    'order_id' => $order->id,
                    'user_id' => $tenant->id,
                    'amount' => (int) $data['amount'],
                    'sender_name' => $data['sender_name'],
                    'sender_bank' => $data['sender_bank'],
                    'transferred_at' => $data['transferred_at'],
                    'proof_path' => $storedPath,
                    'status' => PaymentStatus::Pending,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk(self::PROOF_DISK)->delete($storedPath);

            throw $exception;
        }
    }
}

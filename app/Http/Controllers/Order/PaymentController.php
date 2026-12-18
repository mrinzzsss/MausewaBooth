<?php

namespace App\Http\Controllers\Order;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StorePaymentRequest;
use App\Http\Resources\Order\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\Services\Order\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Thin controller for tenant transfer proof uploads and authorized proof streaming (FR-09, NFR-06).
 */
class PaymentController extends Controller
{
    public function create(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);

        $order->load(['items', 'payment', 'invoice']);

        /** @var User $user */
        $user = $request->user();

        return Inertia::render('orders/payment', [
            'order' => (new OrderResource($order))->resolve(),
            'canUploadPayment' => $user->can('uploadPayment', $order) && $order->payment === null,
        ]);
    }

    public function store(
        StorePaymentRequest $request,
        Order $order,
        PaymentService $service,
    ): RedirectResponse {
        /** @var User $tenant */
        $tenant = $request->user();

        /**
         * @var array{
         *     amount: int,
         *     sender_name: string,
         *     sender_bank: string,
         *     transferred_at: string,
         * } $validated
         */
        $validated = $request->safe()->only([
            'amount',
            'sender_name',
            'sender_bank',
            'transferred_at',
        ]);

        /** @var UploadedFile $proof */
        $proof = $request->file('proof');

        $service->uploadProof($tenant, $order, $validated, $proof);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('order.messages.payment_uploaded'),
        ]);

        return to_route('orders.payment.create', $order);
    }

    public function proof(Order $order): StreamedResponse
    {
        Gate::authorize('view', $order);

        $payment = $order->payment;

        if ($payment === null) {
            abort(404);
        }

        Gate::authorize('view', $payment);

        $disk = Storage::disk(PaymentService::PROOF_DISK);

        if (! $disk->exists($payment->proof_path)) {
            abort(404);
        }

        return $disk->response($payment->proof_path);
    }
}

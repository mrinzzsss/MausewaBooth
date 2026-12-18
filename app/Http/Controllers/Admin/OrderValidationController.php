<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\OrderValidationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectOrderRequest;
use App\Http\Resources\Admin\AdminOrderResource;
use App\Models\Order;
use App\Models\User;
use App\Services\Order\OrderValidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Thin Controller for Admin/Owner order listing, detail, approval, and rejection (FR-13, FR-14, FR-15).
 */
class OrderValidationController extends Controller
{
    public function index(Request $request, OrderValidationService $service): Response
    {
        Gate::authorize('access-admin');

        $status = $request->string('status')->toString();
        $orders = $service->listOrders($status !== '' ? $status : null);

        return Inertia::render('admin/orders/index', [
            'orders' => AdminOrderResource::collection($orders->items())->resolve(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    public function show(Order $order): Response
    {
        Gate::authorize('access-admin');

        $order->load(['user:id,name,email,phone', 'items', 'payment', 'invoice', 'deliveryNote']);

        return Inertia::render('admin/orders/show', [
            'order' => AdminOrderResource::make($order)->resolve(),
        ]);
    }

    public function approve(Request $request, Order $order, OrderValidationService $service): RedirectResponse
    {
        Gate::authorize('access-admin');

        /** @var User $admin */
        $admin = $request->user();

        try {
            $service->approve($admin, $order);
        } catch (InsufficientStockException $exception) {
            return back()->withErrors([
                'approval' => __('admin.orders.errors.insufficient_stock', [
                    'item' => $exception->itemName,
                    'available' => $exception->availableQty,
                ]),
            ]);
        } catch (OrderValidationException $exception) {
            return back()->withErrors([
                'approval' => $exception->getMessage(),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('admin.orders.messages.approved'),
        ]);

        return to_route('admin.orders.show', $order);
    }

    public function reject(RejectOrderRequest $request, Order $order, OrderValidationService $service): RedirectResponse
    {
        Gate::authorize('access-admin');

        /** @var User $admin */
        $admin = $request->user();

        /** @var array{rejection_reason: string} $validated */
        $validated = $request->validated();

        try {
            $service->reject($admin, $order, $validated['rejection_reason']);
        } catch (OrderValidationException $exception) {
            return back()->withErrors([
                'rejection_reason' => $exception->getMessage(),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('admin.orders.messages.rejected'),
        ]);

        return to_route('admin.orders.show', $order);
    }
}

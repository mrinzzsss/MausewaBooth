<?php

namespace App\Http\Controllers\Order;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Resources\Order\CheckoutItemResource;
use App\Http\Resources\Order\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\Services\Order\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Thin controller for tenant order checkout and order tracking (FR-07, FR-10).
 */
class OrderController extends Controller
{
    public function index(Request $request, OrderService $service): Response
    {
        Gate::authorize('viewAny', Order::class);

        /** @var User $tenant */
        $tenant = $request->user();

        return Inertia::render('orders/index', [
            'orders' => OrderResource::collection($service->listOrdersForTenant($tenant))->resolve(),
        ]);
    }

    public function create(OrderService $service): Response
    {
        Gate::authorize('create', Order::class);

        return Inertia::render('orders/create', [
            'items' => CheckoutItemResource::collection($service->listActiveItemsForCheckout())->resolve(),
        ]);
    }

    public function show(Order $order): Response
    {
        Gate::authorize('view', $order);

        $order->load(['items', 'payment', 'invoice']);

        return Inertia::render('orders/show', [
            'order' => (new OrderResource($order))->resolve(),
        ]);
    }

    public function store(StoreOrderRequest $request, OrderService $service): RedirectResponse
    {
        /** @var User $tenant */
        $tenant = $request->user();

        /**
         * @var array{
         *     event_name: string,
         *     setup_date: string,
         *     start_date: string,
         *     end_date: string,
         *     teardown_date: string,
         *     location_address: string,
         *     items: list<array{item_id: int, qty: int}>,
         * } $validated
         */
        $validated = $request->validated();

        $order = $service->createOrder($tenant, $validated);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('order.messages.order_created'),
        ]);

        return to_route('orders.payment.create', $order);
    }
}

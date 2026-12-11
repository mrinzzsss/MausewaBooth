<?php

namespace App\Http\Controllers\Order;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Resources\Order\CheckoutItemResource;
use App\Models\Order;
use App\Models\User;
use App\Services\Order\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Thin controller for tenant order checkout (FR-07).
 */
class OrderController extends Controller
{
    public function create(OrderService $service): Response
    {
        Gate::authorize('create', Order::class);

        return Inertia::render('orders/create', [
            'items' => CheckoutItemResource::collection($service->listActiveItemsForCheckout())->resolve(),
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

        return to_route('orders.create')->with('created_order_code', $order->code);
    }
}

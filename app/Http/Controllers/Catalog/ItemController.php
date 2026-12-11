<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StoreItemRequest;
use App\Http\Requests\Catalog\UpdateItemRequest;
use App\Http\Resources\Catalog\CategoryResource;
use App\Http\Resources\Catalog\ItemResource;
use App\Models\Item;
use App\Services\Catalog\CategoryService;
use App\Services\Catalog\ItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Thin controller for Admin/Owner catalog item management (FR-04).
 */
class ItemController extends Controller
{
    public function index(
        Request $request,
        ItemService $itemService,
        CategoryService $categoryService,
    ): Response {
        Gate::authorize('viewAny', Item::class);

        $search = $request->string('search')->trim()->toString();
        $categoryId = $request->filled('category_id') ? $request->integer('category_id') : null;
        $status = $request->string('status')->toString();
        $normalizedStatus = in_array($status, ['active', 'inactive'], true) ? $status : 'all';

        $items = $itemService->list([
            'search' => $search !== '' ? $search : null,
            'category_id' => $categoryId,
            'status' => $normalizedStatus,
        ]);

        return Inertia::render('catalog/items/index', [
            'items' => ItemResource::collection($items)->resolve(),
            'categories' => CategoryResource::collection($categoryService->list())->resolve(),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'status' => $normalizedStatus,
            ],
        ]);
    }

    public function store(StoreItemRequest $request, ItemService $service): RedirectResponse
    {
        /** @var array{category_id: int, name: string, description?: string|null, price_per_day: int, total_stock: int, is_active?: bool} $validated */
        $validated = $request->validated();
        $service->create($validated, $request->file('photo'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('catalog.messages.item_created'),
        ]);

        return to_route('catalog.items.index');
    }

    public function update(
        UpdateItemRequest $request,
        Item $item,
        ItemService $service,
    ): RedirectResponse {
        /** @var array{category_id: int, name: string, description?: string|null, price_per_day: int, total_stock: int, remove_photo?: bool, is_active?: bool} $validated */
        $validated = $request->validated();
        $service->update($item, $validated, $request->file('photo'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('catalog.messages.item_updated'),
        ]);

        return to_route('catalog.items.index');
    }

    public function toggleActive(Item $item, ItemService $service): RedirectResponse
    {
        Gate::authorize('toggleActive', $item);

        $updated = $service->toggleActive($item);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $updated->is_active
                ? __('catalog.messages.item_activated')
                : __('catalog.messages.item_deactivated'),
        ]);

        return to_route('catalog.items.index');
    }
}

<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StoreCategoryRequest;
use App\Http\Requests\Catalog\UpdateCategoryRequest;
use App\Http\Resources\Catalog\CategoryResource;
use App\Models\Category;
use App\Services\Catalog\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Thin Controller pattern (SETUP-10): authorizes via Policy, validates via Form Request,
 * delegates business logic to CategoryService, and returns Inertia/redirect responses.
 */
class CategoryController extends Controller
{
    public function index(CategoryService $service): Response
    {
        Gate::authorize('viewAny', Category::class);

        return Inertia::render('catalog/categories/index', [
            'categories' => CategoryResource::collection($service->list())->resolve(),
        ]);
    }

    public function store(StoreCategoryRequest $request, CategoryService $service): RedirectResponse
    {
        /** @var array{name: string} $validated */
        $validated = $request->validated();
        $service->create($validated);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('catalog.messages.category_created'),
        ]);

        return to_route('catalog.categories.index');
    }

    public function update(
        UpdateCategoryRequest $request,
        Category $category,
        CategoryService $service,
    ): RedirectResponse {
        /** @var array{name: string} $validated */
        $validated = $request->validated();
        $service->update($category, $validated);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('catalog.messages.category_updated'),
        ]);

        return to_route('catalog.categories.index');
    }

    public function destroy(Category $category, CategoryService $service): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $service->delete($category);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('catalog.messages.category_deleted'),
        ]);

        return to_route('catalog.categories.index');
    }
}

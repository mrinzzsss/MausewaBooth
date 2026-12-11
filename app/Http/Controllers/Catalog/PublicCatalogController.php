<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\Catalog\CategoryResource;
use App\Http\Resources\Catalog\ItemResource;
use App\Services\Catalog\CategoryService;
use App\Services\Catalog\ItemService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Thin controller for the public booth and backdrop catalog (FR-05).
 */
class PublicCatalogController extends Controller
{
    public function index(
        Request $request,
        ItemService $itemService,
        CategoryService $categoryService,
    ): Response {
        $search = $request->string('search')->trim()->toString();
        $categoryId = $request->filled('category_id') ? $request->integer('category_id') : null;

        $items = $itemService->listPublic([
            'search' => $search !== '' ? $search : null,
            'category_id' => $categoryId,
        ]);

        return Inertia::render('catalog/index', [
            'items' => ItemResource::collection($items)->resolve(),
            'categories' => CategoryResource::collection($categoryService->listPublic())->resolve(),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
            ],
        ]);
    }
}

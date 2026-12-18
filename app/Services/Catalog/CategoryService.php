<?php

namespace App\Services\Catalog;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Service pattern (SETUP-10): encapsulates Category business rules and queries
 * so controllers stay thin and reusable.
 */
class CategoryService
{
    /**
     * List all categories ordered alphabetically with their item counts.
     *
     * @return Collection<int, Category>
     */
    public function list(): Collection
    {
        return Category::query()
            ->withCount('items')
            ->orderBy('name')
            ->get();
    }

    /**
     * List categories ordered alphabetically with counts of active public items (FR-05).
     *
     * @return Collection<int, Category>
     */
    public function listPublic(): Collection
    {
        return Category::query()
            ->withCount([
                'items' => fn ($query) => $query->where('is_active', true),
            ])
            ->orderBy('name')
            ->get();
    }

    /**
     * Create a new category from validated data.
     *
     * @param  array{name: string}  $data
     */
    public function create(array $data): Category
    {
        return Category::create([
            'name' => trim($data['name']),
        ]);
    }

    /**
     * Rename an existing category.
     *
     * @param  array{name: string}  $data
     */
    public function update(Category $category, array $data): Category
    {
        $category->update([
            'name' => trim($data['name']),
        ]);

        return $category;
    }

    /**
     * Delete a category only when it contains no items (FR-04).
     *
     * @throws ValidationException
     */
    public function delete(Category $category): void
    {
        if ($category->items()->exists()) {
            throw ValidationException::withMessages([
                'category' => __('catalog.validation.cannot_delete_with_items'),
            ]);
        }

        $category->delete();
    }
}

<?php

namespace App\Services\Catalog;

use App\Models\Item;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Encapsulates Item inventory queries, photo storage, and activation rules (FR-04).
 */
class ItemService
{
    private const PHOTO_DISK = 'public';

    private const PHOTO_DIRECTORY = 'items';

    /**
     * List items with optional search, category, and active status filters.
     *
     * @param  array{search?: string|null, category_id?: int|null, status?: string|null}  $filters
     * @return Collection<int, Item>
     */
    public function list(array $filters = []): Collection
    {
        $search = isset($filters['search']) ? trim($filters['search']) : '';
        $categoryId = $filters['category_id'] ?? null;
        $status = $filters['status'] ?? null;

        return Item::query()
            ->with('category')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->when($categoryId !== null, function ($query) use ($categoryId): void {
                $query->where('category_id', $categoryId);
            })
            ->when($status === 'active', function ($query): void {
                $query->where('is_active', true);
            })
            ->when($status === 'inactive', function ($query): void {
                $query->where('is_active', false);
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * List active catalog items for the public catalog with optional category and search filters (FR-05).
     *
     * @param  array{search?: string|null, category_id?: int|null}  $filters
     * @return Collection<int, Item>
     */
    public function listPublic(array $filters = []): Collection
    {
        $search = isset($filters['search']) ? trim($filters['search']) : '';
        $categoryId = $filters['category_id'] ?? null;

        return Item::query()
            ->active()
            ->with('category')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->when($categoryId !== null, function ($query) use ($categoryId): void {
                $query->where('category_id', $categoryId);
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Create a new catalog item and store its optional public photo.
     *
     * @param  array{
     *     category_id: int,
     *     name: string,
     *     description?: string|null,
     *     price_per_day: int,
     *     total_stock: int,
     *     is_active?: bool,
     * }  $data
     */
    public function create(array $data, ?UploadedFile $photo = null): Item
    {
        $photoPath = $photo?->store(self::PHOTO_DIRECTORY, self::PHOTO_DISK) ?: null;

        return Item::create([
            'category_id' => $data['category_id'],
            'name' => trim($data['name']),
            'description' => isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null,
            'price_per_day' => $data['price_per_day'],
            'total_stock' => $data['total_stock'],
            'photo_path' => $photoPath,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * Update an existing catalog item, replacing or removing its stored photo when requested.
     *
     * @param  array{
     *     category_id: int,
     *     name: string,
     *     description?: string|null,
     *     price_per_day: int,
     *     total_stock: int,
     *     remove_photo?: bool,
     *     is_active?: bool,
     * }  $data
     */
    public function update(Item $item, array $data, ?UploadedFile $photo = null): Item
    {
        $photoPath = $item->photo_path;
        $oldPhotoPath = $item->photo_path;

        if ($photo !== null) {
            $storedPath = $photo->store(self::PHOTO_DIRECTORY, self::PHOTO_DISK);
            $photoPath = $storedPath !== false ? $storedPath : $photoPath;
        } elseif (! empty($data['remove_photo'])) {
            $photoPath = null;
        }

        $item->update([
            'category_id' => $data['category_id'],
            'name' => trim($data['name']),
            'description' => isset($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null,
            'price_per_day' => $data['price_per_day'],
            'total_stock' => $data['total_stock'],
            'photo_path' => $photoPath,
            'is_active' => $data['is_active'] ?? $item->is_active,
        ]);

        // Clean up the replaced or removed photo after the database update succeeds.
        if ($oldPhotoPath !== null && $oldPhotoPath !== $photoPath) {
            Storage::disk(self::PHOTO_DISK)->delete($oldPhotoPath);
        }

        return $item;
    }

    /**
     * Toggle an item's active visibility without deleting order history or stock locks (FR-04).
     */
    public function toggleActive(Item $item): Item
    {
        $item->update([
            'is_active' => ! $item->is_active,
        ]);

        return $item;
    }
}

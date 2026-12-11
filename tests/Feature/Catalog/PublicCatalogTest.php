<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_active_items_grouped_with_categories_without_login(): void
    {
        $booth = Category::factory()->create(['name' => 'Booth']);
        $backdrop = Category::factory()->create(['name' => 'Backdrop']);

        $activeBooth = Item::factory()->for($booth)->create([
            'name' => 'Booth Kayu 2x2',
            'description' => 'Booth kayu minimalis untuk pameran.',
            'price_per_day' => 750000,
            'total_stock' => 4,
            'photo_path' => 'items/booth-kayu.jpg',
            'is_active' => true,
        ]);

        Item::factory()->for($booth)->inactive()->create([
            'name' => 'Booth Rusak',
        ]);

        $activeBackdrop = Item::factory()->for($backdrop)->create([
            'name' => 'Backdrop Vinyl 3x2',
            'description' => 'Backdrop printing custom ukuran 3x2 meter.',
            'price_per_day' => 500000,
            'total_stock' => 2,
            'photo_path' => null,
            'is_active' => true,
        ]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/index')
                ->has('items', 2)
                ->where('items.0.id', $activeBackdrop->id)
                ->where('items.0.name', 'Backdrop Vinyl 3x2')
                ->where('items.0.description', 'Backdrop printing custom ukuran 3x2 meter.')
                ->where('items.0.price_per_day', 500000)
                ->where('items.0.category_name', 'Backdrop')
                ->where('items.0.photo_url', null)
                ->where('items.1.id', $activeBooth->id)
                ->where('items.1.name', 'Booth Kayu 2x2')
                ->where('items.1.price_per_day', 750000)
                ->where('items.1.category_name', 'Booth')
                ->where('items.1.photo_url', fn (?string $url) => is_string($url) && str_contains($url, 'items/booth-kayu.jpg'))
                ->missing('items.1.photo_path')
                ->has('categories', 2)
                ->where('categories.0.name', 'Backdrop')
                ->where('categories.0.items_count', 1)
                ->where('categories.1.name', 'Booth')
                ->where('categories.1.items_count', 1)
            );
    }

    public function test_public_catalog_filters_by_category_and_search_while_excluding_inactive_items(): void
    {
        $booth = Category::factory()->create(['name' => 'Booth']);
        $backdrop = Category::factory()->create(['name' => 'Backdrop']);

        $matchingItem = Item::factory()->for($booth)->create([
            'name' => 'Booth Portable Premium',
            'is_active' => true,
        ]);

        Item::factory()->for($booth)->inactive()->create([
            'name' => 'Booth Portable Nonaktif',
        ]);

        Item::factory()->for($backdrop)->create([
            'name' => 'Backdrop Portable',
            'is_active' => true,
        ]);

        $this->get(route('catalog.index', [
            'category_id' => $booth->id,
            'search' => 'Portable',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/index')
                ->has('items', 1)
                ->where('items.0.id', $matchingItem->id)
                ->where('filters.category_id', $booth->id)
                ->where('filters.search', 'Portable')
            );
    }

    public function test_authenticated_tenant_and_admin_can_access_public_catalog(): void
    {
        $tenant = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($tenant)
            ->get(route('catalog.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('catalog.index'))
            ->assertOk();
    }
}

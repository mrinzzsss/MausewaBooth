<?php

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Feature test pattern (SETUP-10): covers happy paths, business rules, and denied access.
 */
class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_categories_ordered_alphabetically(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Zebra']);
        Category::factory()->create(['name' => 'Backdrop']);

        $this->actingAs($admin)
            ->get(route('catalog.categories.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/categories/index')
                ->has('categories', 2)
                ->where('categories.0.name', 'Backdrop')
                ->where('categories.1.name', 'Zebra'),
            );
    }

    public function test_admin_can_create_update_and_delete_empty_category(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('catalog.categories.store'), ['name' => 'Booth'])
            ->assertRedirect(route('catalog.categories.index'));

        $category = Category::where('name', 'Booth')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('catalog.categories.update', $category), ['name' => 'Booth Premium'])
            ->assertRedirect(route('catalog.categories.index'));

        $this->assertSame('Booth Premium', $category->fresh()->name);

        $this->actingAs($admin)
            ->delete(route('catalog.categories.destroy', $category))
            ->assertRedirect(route('catalog.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['name' => 'Booth']);

        $this->actingAs($admin)
            ->post(route('catalog.categories.store'), ['name' => 'Booth'])
            ->assertSessionHasErrors('name');
    }

    public function test_category_with_items_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['name' => 'Backdrop']);

        Item::create([
            'category_id' => $category->id,
            'name' => 'Backdrop 3x2',
            'price_per_day' => 600000,
            'total_stock' => 2,
        ]);

        $this->actingAs($admin)
            ->delete(route('catalog.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_tenant_is_forbidden_from_managing_categories(): void
    {
        $tenant = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Booth']);

        $this->actingAs($tenant)->get(route('catalog.categories.index'))->assertForbidden();
        $this->actingAs($tenant)->post(route('catalog.categories.store'), ['name' => 'New'])->assertForbidden();
        $this->actingAs($tenant)->put(route('catalog.categories.update', $category), ['name' => 'Edit'])->assertForbidden();
        $this->actingAs($tenant)->delete(route('catalog.categories.destroy', $category))->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('catalog.categories.index'))->assertRedirect(route('login'));
    }
}

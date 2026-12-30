<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CategoryReorderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_reorder_categories(): void
    {
        $this->post(route('categories.reorder'), [
            'ids' => [1],
        ])->assertRedirect(route('login'));
    }

    public function test_reorder_is_forbidden_without_stock_manage(): void
    {
        Permission::findOrCreate('stock.view');

        $user = User::factory()->create();
        $user->givePermissionTo('stock.view');
        $category = Category::factory()->create(['sort_order' => 1]);

        $this->actingAs($user)
            ->post(route('categories.reorder'), [
                'ids' => [$category->id],
            ])
            ->assertForbidden();

        $this->assertSame(1, $category->fresh()->sort_order);
    }

    public function test_main_categories_can_be_reordered(): void
    {
        $user = $this->manager();
        $first = Category::factory()->create(['name' => 'Birinci', 'sort_order' => 1]);
        $second = Category::factory()->create(['name' => 'İkinci', 'sort_order' => 2]);
        $third = Category::factory()->create(['name' => 'Üçüncü', 'sort_order' => 3]);

        $this->actingAs($user)
            ->from(route('products.index'))
            ->post(route('categories.reorder'), [
                'root_id' => null,
                'ids' => [$third->id, $first->id, $second->id],
            ])
            ->assertRedirect(route('products.index'));

        $this->assertSame(1, $third->fresh()->sort_order);
        $this->assertSame(2, $first->fresh()->sort_order);
        $this->assertSame(3, $second->fresh()->sort_order);
    }

    public function test_subcategories_can_be_reordered_within_their_root(): void
    {
        $user = $this->manager();
        $root = Category::factory()->create(['name' => 'Kök', 'sort_order' => 1]);
        $otherRoot = Category::factory()->create(['name' => 'Diğer kök', 'sort_order' => 2]);
        $first = Category::factory()->create([
            'name' => 'Alt bir',
            'parent_id' => $root->id,
            'sort_order' => 1,
        ]);
        $second = Category::factory()->create([
            'name' => 'Alt iki',
            'parent_id' => $root->id,
            'sort_order' => 2,
        ]);
        $untouched = Category::factory()->create([
            'name' => 'Diğer alt',
            'parent_id' => $otherRoot->id,
            'sort_order' => 9,
        ]);

        $this->actingAs($user)
            ->from(route('products.index'))
            ->post(route('categories.reorder'), [
                'root_id' => $root->id,
                'ids' => [$second->id, $first->id],
            ])
            ->assertRedirect(route('products.index'));

        $this->assertSame(1, $second->fresh()->sort_order);
        $this->assertSame(2, $first->fresh()->sort_order);
        $this->assertSame(9, $untouched->fresh()->sort_order);
    }

    public function test_reorder_rejects_an_incomplete_category_list(): void
    {
        $user = $this->manager();
        $first = Category::factory()->create(['sort_order' => 1]);
        Category::factory()->create(['sort_order' => 2]);

        $this->actingAs($user)
            ->from(route('products.index'))
            ->post(route('categories.reorder'), [
                'ids' => [$first->id],
            ])
            ->assertRedirect(route('products.index'))
            ->assertSessionHasErrors([
                'ids' => 'Sıralanacak kategoriler eksik veya geçersiz.',
            ]);

        $this->assertSame(1, $first->fresh()->sort_order);
    }

    public function test_reorder_does_not_change_another_companys_categories(): void
    {
        $company = Company::factory()->create();
        $other = Company::factory()->create();
        $user = $this->manager(['company_id' => $company->id]);
        $own = Category::factory()->create([
            'company_id' => $company->id,
            'sort_order' => 1,
        ]);
        $foreign = Category::factory()->create([
            'company_id' => $other->id,
            'sort_order' => 4,
        ]);

        $this->actingAs($user)
            ->from(route('products.index'))
            ->post(route('categories.reorder'), [
                'ids' => [$foreign->id, $own->id],
            ])
            ->assertRedirect(route('products.index'))
            ->assertSessionHasErrors('ids');

        $this->assertSame(1, $own->fresh()->sort_order);
        $this->assertSame(4, $foreign->fresh()->sort_order);
    }

    public function test_products_page_lists_categories_by_sort_order(): void
    {
        $this->withoutVite();
        $user = $this->manager();
        $second = Category::factory()->create(['name' => 'Sonra', 'sort_order' => 2]);
        $first = Category::factory()->create(['name' => 'Önce', 'sort_order' => 1]);

        $this->actingAs($user)
            ->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Products/Index')
                ->where('categories.0.id', $first->id)
                ->where('categories.1.id', $second->id));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function manager(array $attributes = []): User
    {
        Permission::findOrCreate('stock.view');
        Permission::findOrCreate('stock.manage');

        $user = User::factory()->create($attributes);
        $user->givePermissionTo(['stock.view', 'stock.manage']);

        return $user;
    }
}

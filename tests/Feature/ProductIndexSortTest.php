<?php

namespace Tests\Feature;

use App\Enums\UserAccessLevel;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductIndexSortTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_products_keep_the_default_catalog_order_without_a_sort(): void
    {
        $user = $this->manager();

        Product::factory()->create(['name' => 'Zeta', 'sort_order' => 2, 'quantity_piece' => 1]);
        Product::factory()->create(['name' => 'Alfa', 'sort_order' => 1, 'quantity_piece' => 90]);
        Product::factory()->create(['name' => 'Beta', 'sort_order' => 1, 'quantity_piece' => 40]);

        $this->actingAs($user)
            ->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Products/Index')
                ->where('filters.sort', null)
                ->where('products.data.0.name', 'Alfa')
                ->where('products.data.1.name', 'Beta')
                ->where('products.data.2.name', 'Zeta'));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: list<string>}>
     */
    public static function productSorts(): array
    {
        return [
            'piece ascending' => ['quantity_piece_asc', 'quantity_piece', ['Düşük', 'Orta', 'Yüksek']],
            'piece descending' => ['quantity_piece_desc', 'quantity_piece', ['Yüksek', 'Orta', 'Düşük']],
            'warehouse ascending' => ['warehouse_quantity_asc', 'warehouse_quantity', ['Düşük', 'Orta', 'Yüksek']],
            'warehouse descending' => ['warehouse_quantity_desc', 'warehouse_quantity', ['Yüksek', 'Orta', 'Düşük']],
            'pallet ascending' => ['quantity_pallet_asc', 'quantity_pallet', ['Düşük', 'Orta', 'Yüksek']],
            'pallet descending' => ['quantity_pallet_desc', 'quantity_pallet', ['Yüksek', 'Orta', 'Düşük']],
        ];
    }

    /**
     * @param  list<string>  $expectedNames
     */
    #[DataProvider('productSorts')]
    public function test_products_can_be_sorted_by_quantity_columns(string $sort, string $column, array $expectedNames): void
    {
        $user = $this->manager();

        Product::factory()->create(['name' => 'Yüksek', $column => 30, 'sort_order' => 1]);
        Product::factory()->create(['name' => 'Düşük', $column => 10, 'sort_order' => 2]);
        Product::factory()->create(['name' => 'Orta', $column => 20, 'sort_order' => 3]);

        $this->actingAs($user)
            ->get(route('products.index', ['sort' => $sort]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Products/Index')
                ->where('filters.sort', $sort)
                ->where('products.data.0.name', $expectedNames[0])
                ->where('products.data.1.name', $expectedNames[1])
                ->where('products.data.2.name', $expectedNames[2]));
    }

    public function test_low_stock_see_all_sort_lists_products_from_lowest_piece_count(): void
    {
        $user = $this->manager();

        Product::factory()->create(['name' => 'Bol stok', 'quantity_piece' => 80, 'sort_order' => 1]);
        Product::factory()->create(['name' => 'Az stok', 'quantity_piece' => 2, 'sort_order' => 2]);
        Product::factory()->create(['name' => 'Orta stok', 'quantity_piece' => 15, 'sort_order' => 3]);

        $this->actingAs($user)
            ->get(route('products.index', ['sort' => 'quantity_piece_asc']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort', 'quantity_piece_asc')
                ->where('products.data.0.name', 'Az stok')
                ->where('products.data.1.name', 'Orta stok')
                ->where('products.data.2.name', 'Bol stok'));
    }

    public function test_unknown_sort_falls_back_to_the_default_catalog_order(): void
    {
        $user = $this->manager();

        Product::factory()->create(['name' => 'İkinci', 'sort_order' => 2, 'quantity_piece' => 1]);
        Product::factory()->create(['name' => 'Birinci', 'sort_order' => 1, 'quantity_piece' => 50]);

        $this->actingAs($user)
            ->get(route('products.index', ['sort' => 'quantity_piece;drop table products']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort', null)
                ->where('products.data.0.name', 'Birinci')
                ->where('products.data.1.name', 'İkinci'));
    }

    public function test_piece_sort_is_ignored_when_the_piece_column_is_hidden(): void
    {
        Permission::findOrCreate('columns.piece');

        $user = User::factory()->create([
            'access_level' => UserAccessLevel::Staff,
        ]);

        Product::factory()->create(['name' => 'İkinci', 'sort_order' => 2, 'quantity_piece' => 1]);
        Product::factory()->create(['name' => 'Birinci', 'sort_order' => 1, 'quantity_piece' => 50]);

        $this->actingAs($user)
            ->get(route('products.index', ['sort' => 'quantity_piece_asc']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort', null)
                ->where('products.data.0.name', 'Birinci')
                ->where('products.data.0.quantity_piece', null)
                ->where('products.data.1.name', 'İkinci'));
    }

    private function manager(): User
    {
        return User::factory()->create([
            'access_level' => UserAccessLevel::Manager,
        ]);
    }
}

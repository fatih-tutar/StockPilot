<?php

namespace Tests\Feature;

use App\Enums\FactoryOrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\ShipmentStatus;
use App\Models\Category;
use App\Models\CategoryColumnDefinition;
use App\Models\Client;
use App\Models\Factory;
use App\Models\FactoryOrder;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\CategoryColumnDefinitionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function userWithOpsPermissions(): User
    {
        $permissions = [
            'stock.view',
            'clients.view',
            'quotes.view',
            'shipments.view',
            'factory_orders.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_shows_operational_summary(): void
    {
        $user = $this->userWithOpsPermissions();
        $client = Client::factory()->create(['is_active' => true]);

        Product::factory()->create([
            'name' => 'Low Stock Widget',
            'quantity_piece' => 2,
            'low_stock_threshold' => 10,
            'is_active' => true,
        ]);

        Quote::factory()->create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'status' => QuoteStatus::Draft,
            'number' => 'Q-2026-0100',
        ]);

        Shipment::factory()->create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Preparing,
        ]);

        Shipment::factory()->create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Received,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->missing('stats')
                ->has('lowStockProducts', 1)
                ->has('openQuotes', 1)
                ->where('panelPageSize', 4)
                ->has('shipmentTabs', 3)
                ->where('shipmentTabs.0.status', 'received')
                ->where('shipmentTabs.1.status', 'preparing')
                ->where('shipmentTabs.2.status', 'invoiced')
                ->has('shipmentTabs.0.shipments', 1)
                ->has('shipmentTabs.1.shipments', 1)
                ->has('shipmentTabs.2.shipments', 0)
                ->where('shipmentTabs.0.shipments.0.client.name', $client->name)
                ->has('factoryOrderTabs', 2)
                ->where('factoryOrderTabs.0.status', 'open')
                ->where('factoryOrderTabs.1.status', 'received')
                ->where('can.shipments_manage', false)
                ->where('can.stock_manage', false)
                ->where('can.factory_orders', true)
                ->where('can.factory_orders_manage', false)
                ->where('factoryOrderDestinations', []));
    }

    public function test_dashboard_includes_product_row_actions_for_low_stock_products(): void
    {
        $this->seed(CategoryColumnDefinitionSeeder::class);

        $permissions = [
            'stock.view',
            'stock.manage',
            'quotes.manage',
            'shipments.manage',
            'factory_orders.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        $factory = Factory::factory()->create(['name' => 'Profil Fabrikası']);
        $vehicle = Vehicle::factory()->create(['name' => 'Kamyonet']);
        $category = Category::factory()->create(['name' => 'PRES PROFİL']);
        $category->columnDefinitions()->sync(
            CategoryColumnDefinition::query()
                ->whereIn('name', ['offer_button', 'order_button', 'shipment_button', 'edit_button'])
                ->pluck('id'),
        );

        Product::factory()->create([
            'category_id' => $category->id,
            'factory_id' => $factory->id,
            'name' => 'Low Stock Widget',
            'quantity_piece' => 2,
            'low_stock_threshold' => 10,
            'sale_price' => 18.5,
            'default_order_quantity' => 40,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('lowStockProducts', 1)
                ->where('lowStockProducts.0.category_name', 'PRES PROFİL')
                ->missing('lowStockProducts.0.sku')
                ->where('lowStockProducts.0.factory_id', $factory->id)
                ->where('lowStockProducts.0.default_order_quantity', 40)
                ->where('lowStockProducts.0.actions', [
                    'offer_button',
                    'order_button',
                    'shipment_button',
                    'edit_button',
                ])
                ->where('factories.0.id', $factory->id)
                ->where('vehicles.0.id', $vehicle->id)
                ->has('staff')
                ->where('can.stock_manage', true)
                ->where('can.factory_orders_manage', true)
                ->where('factoryOrderDestinations.0.value', 'piece')
                ->where('factoryOrderDestinations.0.label', 'Adet'));
    }

    public function test_dashboard_hides_factory_order_action_without_manage_permission(): void
    {
        $this->seed(CategoryColumnDefinitionSeeder::class);

        Permission::findOrCreate('stock.view');
        Permission::findOrCreate('stock.manage');

        $user = User::factory()->create();
        $user->givePermissionTo(['stock.view', 'stock.manage']);

        $category = Category::factory()->create();
        $category->columnDefinitions()->sync(
            CategoryColumnDefinition::query()
                ->whereIn('name', ['order_button', 'edit_button'])
                ->pluck('id'),
        );

        Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Low Stock Widget',
            'quantity_piece' => 2,
            'low_stock_threshold' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('lowStockProducts.0.actions', ['edit_button'])
                ->where('can.stock_manage', true));
    }

    public function test_dashboard_shows_factory_orders_in_status_columns(): void
    {
        $user = $this->userWithOpsPermissions();
        $factory = Factory::factory()->create(['name' => 'Profil Fabrikası']);

        FactoryOrder::factory()->create([
            'factory_id' => $factory->id,
            'product_name' => '40x40 profil',
            'status' => FactoryOrderStatus::Open,
        ]);

        FactoryOrder::factory()->create([
            'factory_id' => $factory->id,
            'product_name' => 'Teslim alınan profil',
            'status' => FactoryOrderStatus::Received,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('factoryOrderTabs.0.orders', 1)
                ->has('factoryOrderTabs.1.orders', 1)
                ->where('factoryOrderTabs.0.orders.0.factory_name', 'Profil Fabrikası')
                ->where('factoryOrderTabs.0.orders.0.product_name', '40x40 profil')
                ->where('factoryOrderTabs.1.orders.0.product_name', 'Teslim alınan profil'));
    }

    public function test_dashboard_lists_the_most_recently_received_factory_order_first(): void
    {
        $user = $this->userWithOpsPermissions();
        $factory = Factory::factory()->create(['name' => 'Profil Fabrikası']);

        $newerReceived = FactoryOrder::factory()->create([
            'factory_id' => $factory->id,
            'product_name' => 'Yeni teslim',
            'status' => FactoryOrderStatus::Received,
        ]);
        $newerReceived->forceFill(['updated_at' => now()])->saveQuietly();

        $olderReceived = FactoryOrder::factory()->create([
            'factory_id' => $factory->id,
            'product_name' => 'Eski teslim',
            'status' => FactoryOrderStatus::Received,
        ]);
        $olderReceived->forceFill(['updated_at' => now()->subDay()])->saveQuietly();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('factoryOrderTabs.1.orders.0.product_name', 'Yeni teslim')
                ->where('factoryOrderTabs.1.orders.0.id', $newerReceived->id)
                ->where('factoryOrderTabs.1.orders.1.product_name', 'Eski teslim')
                ->where('factoryOrderTabs.1.orders.1.id', $olderReceived->id));
    }

    public function test_dashboard_loads_enough_shipments_for_show_more(): void
    {
        $user = $this->userWithOpsPermissions();
        $client = Client::factory()->create(['is_active' => true]);

        Shipment::factory()->count(6)->create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Received,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('shipmentTabs.0.shipments', 6)
                ->where('panelPageSize', 4));
    }
}

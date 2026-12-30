<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Category;
use App\Models\Client;
use App\Models\Company;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function userWithShipmentsPermission(): User
    {
        foreach (['shipments.view', 'shipments.manage'] as $permission) {
            Permission::findOrCreate($permission);
        }

        $user = User::factory()->create();
        $user->givePermissionTo(['shipments.view', 'shipments.manage']);

        return $user;
    }

    public function test_shipments_index_requires_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('shipments.index'))
            ->assertForbidden();
    }

    public function test_shipments_index_lists_received_orders_as_cards(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create(['name' => 'Nova Build']);

        Shipment::factory()->create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Received,
        ]);

        Shipment::factory()->create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Preparing,
        ]);

        $this->actingAs($user)
            ->get(route('shipments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Shipments/Index')
                ->has('columns', 3)
                ->where('columns.0.status', 'received')
                ->where('columns.1.status', 'preparing')
                ->where('columns.2.status', 'invoiced')
                ->has('columns.0.shipments', 1)
                ->has('columns.1.shipments', 1)
                ->where('columns.0.shipments.0.client.name', 'Nova Build')
                ->missing('columns.0.shipments.0.number'));
    }

    public function test_shipments_index_limits_invoiced_orders_to_ten_cards(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create();

        Shipment::factory()->count(11)->create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Invoiced,
        ]);

        Shipment::factory()->count(11)->create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Received,
        ]);

        $this->actingAs($user)
            ->get(route('shipments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Shipments/Index')
                ->has('columns.0.shipments', 11)
                ->has('columns.2.shipments', 10)
                ->where('columns.2.has_more', true)
                ->where('filters.invoiced_limit', 10));
    }

    public function test_shipments_index_loads_more_invoiced_orders_when_limit_increases(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create();

        Shipment::factory()->count(12)->create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Invoiced,
        ]);

        $this->actingAs($user)
            ->get(route('shipments.index', ['invoiced_limit' => 20]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Shipments/Index')
                ->has('columns.2.shipments', 12)
                ->where('columns.2.has_more', false)
                ->where('filters.invoiced_limit', 20));
    }

    public function test_shipment_can_be_created_with_items(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create();
        $product = Product::factory()->create(['name' => '20x20 beyaz']);
        $vehicle = Vehicle::factory()->create([
            'name' => 'Sevk Aracı',
            'license_plate' => '34 SP 10',
            'driver_name' => 'Test Şoför',
        ]);

        $response = $this->actingAs($user)
            ->from(route('shipments.index'))
            ->post(route('shipments.store'), [
                'client_id' => $client->id,
                'ship_type' => 'Tarafımızca sevk',
                'vehicle_id' => $vehicle->id,
                'notes' => 'Kapı önü',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity_piece' => 12,
                        'unit_price' => 25.5,
                    ],
                ],
            ]);

        $shipment = Shipment::query()->first();

        $this->assertNotNull($shipment);
        $response->assertRedirect(route('shipments.index'));
        $this->assertSame(ShipmentStatus::Received, $shipment->status);
        $this->assertFalse(isset($shipment->getAttributes()['number']));
        $this->assertSame('Tarafımızca sevk', $shipment->ship_type->value);
        $this->assertSame($vehicle->id, $shipment->vehicle_id);
        $this->assertSame('Kapı önü', $shipment->notes);
        $this->assertCount(1, $shipment->items);
        $this->assertSame(12, $shipment->items->first()->quantity_piece);
        $this->assertSame($product->id, $shipment->items->first()->product_id);
        $this->assertSame('25.50', $shipment->items->first()->unit_price);
        $response->assertSessionHas('success', 'Müşteri siparişi oluşturuldu.');
    }

    public function test_received_order_can_move_through_preparing_invoiced_and_archive(): void
    {
        $user = $this->userWithShipmentsPermission();
        $shipment = Shipment::factory()->create([
            'user_id' => $user->id,
            'status' => ShipmentStatus::Received,
        ]);

        $this->actingAs($user)
            ->patch(route('shipments.status', $shipment), ['status' => 'preparing'])
            ->assertRedirect();

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::Preparing, $shipment->status);
        $this->assertSame($user->id, $shipment->prepared_by);

        $this->actingAs($user)
            ->patch(route('shipments.status', $shipment), ['status' => 'invoiced'])
            ->assertRedirect();

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::Invoiced, $shipment->status);
        $this->assertSame($user->id, $shipment->invoiced_by);

        $this->actingAs($user)
            ->from(route('shipments.index'))
            ->patch(route('shipments.status', $shipment), ['status' => 'archived'])
            ->assertRedirect(route('shipments.index'));

        $this->assertSame(ShipmentStatus::Archived, $shipment->refresh()->status);

        $this->actingAs($user)
            ->get(route('shipments.archive'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Shipments/Archive')
                ->has('shipments.data', 1));
    }

    public function test_status_transition_rejects_invalid_jumps(): void
    {
        $user = $this->userWithShipmentsPermission();
        $shipment = Shipment::factory()->create([
            'user_id' => $user->id,
            'status' => ShipmentStatus::Received,
        ]);

        $this->actingAs($user)
            ->from(route('shipments.index'))
            ->patch(route('shipments.status', $shipment), ['status' => 'archived'])
            ->assertRedirect(route('shipments.index'))
            ->assertSessionHasErrors('status');
    }

    public function test_print_page_is_available(): void
    {
        $user = $this->userWithShipmentsPermission();
        $shipment = Shipment::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('shipments.print', $shipment))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Shipments/Print')
                ->where('shipment.id', $shipment->id));
    }

    public function test_invoiced_list_requires_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('shipments.invoiced-list'))
            ->assertForbidden();
    }

    public function test_invoiced_list_groups_unique_products_from_invoiced_customer_orders(): void
    {
        $this->travelTo('2026-12-30 12:00:00');

        $user = $this->userWithShipmentsPermission();
        $main = Category::factory()->create(['name' => 'PRES PROFİL']);
        $sub = Category::factory()->create([
            'parent_id' => $main->id,
            'name' => 'BORU',
        ]);
        $shared = Product::factory()->create([
            'category_id' => $sub->id,
            'name' => '20*2mm',
            'warehouse_quantity' => 14,
            'quantity_pallet' => 2,
            'shelf' => 'A3',
        ]);
        $onlyPreparing = Product::factory()->create([
            'category_id' => $sub->id,
            'name' => 'Hazırlanan ürün',
        ]);
        $manualProduct = Product::factory()->create([
            'category_id' => $sub->id,
            'name' => 'Manuel ürün',
        ]);
        $deleted = Product::factory()->create([
            'category_id' => $sub->id,
            'name' => 'Silinmiş ürün',
        ]);

        $firstInvoice = Shipment::factory()->create([
            'user_id' => $user->id,
            'status' => ShipmentStatus::Invoiced,
        ]);
        $secondInvoice = Shipment::factory()->create([
            'user_id' => $user->id,
            'status' => ShipmentStatus::Invoiced,
        ]);
        $preparing = Shipment::factory()->create([
            'user_id' => $user->id,
            'status' => ShipmentStatus::Preparing,
        ]);
        $manual = Shipment::factory()->manual()->create([
            'user_id' => $user->id,
            'status' => ShipmentStatus::Invoiced,
        ]);

        ShipmentItem::factory()->create([
            'shipment_id' => $firstInvoice->id,
            'product_id' => $shared->id,
        ]);
        ShipmentItem::factory()->create([
            'shipment_id' => $secondInvoice->id,
            'product_id' => $shared->id,
        ]);
        ShipmentItem::factory()->create([
            'shipment_id' => $firstInvoice->id,
            'product_id' => $deleted->id,
        ]);
        ShipmentItem::factory()->create([
            'shipment_id' => $preparing->id,
            'product_id' => $onlyPreparing->id,
        ]);
        ShipmentItem::factory()->create([
            'shipment_id' => $manual->id,
            'product_id' => $manualProduct->id,
        ]);

        $deleted->delete();

        $this->actingAs($user)
            ->get(route('shipments.invoiced-list'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Shipments/InvoicedList')
                ->where('reportDate', '30.12.2026')
                ->has('groups', 1)
                ->where('groups.0.name', 'PRES PROFİL')
                ->has('groups.0.subs', 1)
                ->where('groups.0.subs.0.name', 'BORU')
                ->has('groups.0.subs.0.products', 1)
                ->where('groups.0.subs.0.products.0.name', '20*2mm')
                ->where('groups.0.subs.0.products.0.warehouse', 14)
                ->where('groups.0.subs.0.products.0.pallet', 2)
                ->where('groups.0.subs.0.products.0.shelf', 'A3'));
    }

    public function test_create_form_data_requires_manage_permission(): void
    {
        $user = User::factory()->create();
        Permission::findOrCreate('shipments.view');
        $user->givePermissionTo('shipments.view');

        $this->actingAs($user)
            ->getJson(route('shipments.create-data'))
            ->assertForbidden();
    }

    public function test_create_form_data_lists_vehicles_and_ship_types(): void
    {
        $user = $this->userWithShipmentsPermission();
        Vehicle::factory()->create(['name' => 'Deneme Araç']);

        $this->actingAs($user)
            ->getJson(route('shipments.create-data'))
            ->assertOk()
            ->assertJsonPath('vehicles.0.name', 'Deneme Araç')
            ->assertJsonStructure(['vehicles', 'shipTypeOptions']);
    }

    public function test_shipment_editor_is_available_to_viewers(): void
    {
        $user = User::factory()->create();
        Permission::findOrCreate('shipments.view');
        $user->givePermissionTo('shipments.view');
        $shipment = Shipment::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->getJson(route('shipments.editor', $shipment))
            ->assertOk()
            ->assertJsonStructure(['shipment', 'vehicles', 'shipTypeOptions'])
            ->assertJsonPath('shipment.client_name', $shipment->client->name)
            ->assertJsonMissingPath('shipment.number');
    }

    public function test_shipment_editor_requires_view_permission(): void
    {
        $user = User::factory()->create();
        $shipment = Shipment::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->getJson(route('shipments.editor', $shipment))
            ->assertForbidden();
    }

    public function test_legacy_import_keeps_shipment_lines_vehicle_and_workflow_status(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $product = Product::factory()->create(['name' => 'Profil 40']);
        $vehicle = Vehicle::factory()->create([
            'license_plate' => '34 SP 10',
            'driver_name' => 'Deneme Şoför',
        ]);
        $directory = storage_path('framework/testing/shipments-import');

        File::ensureDirectoryExists($directory);
        File::put($directory.'/sevkiyat.csv', implode("\n", [
            'id,urunler,firma_id,adetler,kilolar,fiyatlar,olusturan,hazirlayan,faturaci,sevk_tipi,arac_id,aciklama,manuel,durum,nakliye_durumu,silik,saniye,sirket_id',
            "30,\"{$product->id},88\",{$client->id},\"6,2\",25,10-12,{$user->id},0,0,2,{$vehicle->id},Kapı önü,1,0,0,0,1609459200,{$company->id}",
            "31,{$product->id},{$client->id},1,0,9,{$user->id},0,0,0,0,,0,3,0,1,1609459300,{$company->id}",
            "32,{$product->id},999999,1,0,9,{$user->id},0,0,0,0,,0,0,0,0,1609459400,{$company->id}",
            "33,{$product->id},{$client->id},4,0,15,999999,0,0,4,0,,0,3,0,0,1609545600,{$company->id}",
        ]));

        try {
            $this->artisan('stockpilot:import-legacy', [
                'path' => $directory,
                '--only' => 'shipments',
            ])->assertSuccessful();

            $this->artisan('stockpilot:import-legacy', [
                'path' => $directory,
                '--only' => 'shipments',
            ])->assertSuccessful();
        } finally {
            File::deleteDirectory($directory);
        }

        $open = Shipment::query()->with('items')->find(30);
        $this->assertNotNull($open);
        $this->assertSame($client->id, $open->client_id);
        $this->assertSame($user->id, $open->user_id);
        $this->assertSame($company->id, $open->company_id);
        $this->assertSame(ShipmentStatus::Received, $open->status);
        $this->assertSame($vehicle->id, $open->vehicle_id);
        $this->assertSame('Tarafımızca sevk', $open->ship_type?->value);
        $this->assertSame('2021-01-01', $open->ship_date->toDateString());
        $this->assertSame('Kapı önü', $open->notes);
        $this->assertTrue($open->is_manual);
        $this->assertTrue($open->on_shipment_plan);
        $this->assertSame('25.000', $open->weight_kg);
        $this->assertCount(2, $open->items);
        $this->assertSame($product->id, $open->items[0]->product_id);
        $this->assertSame(6, $open->items[0]->quantity_piece);
        $this->assertSame('10.00', $open->items[0]->unit_price);
        $this->assertNull($open->items[1]->product_id);
        $this->assertSame(2, $open->items[1]->quantity_piece);
        $this->assertSame('12.00', $open->items[1]->unit_price);

        $removed = Shipment::withTrashed()->find(31);
        $this->assertNotNull($removed);
        $this->assertSame(ShipmentStatus::Archived, $removed->status);
        $this->assertSoftDeleted($removed);
        $this->assertNull(Shipment::withTrashed()->find(32));

        $archived = Shipment::query()->find(33);
        $this->assertNotNull($archived);
        $this->assertSame(ShipmentStatus::Archived, $archived->status);
        $this->assertSame($user->id, $archived->user_id);
        $this->assertSame('Kargo Teslim', $archived->ship_type?->value);
        $this->assertSame(3, Shipment::withTrashed()->count());
    }
}

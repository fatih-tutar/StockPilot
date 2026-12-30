<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\ShipmentType;
use App\Models\Client;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ShipmentPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function userWithShipmentsPermission(bool $manage = true): User
    {
        foreach (['shipments.view', 'shipments.manage'] as $permission) {
            Permission::findOrCreate($permission);
        }

        $user = User::factory()->create();
        $user->givePermissionTo($manage ? ['shipments.view', 'shipments.manage'] : ['shipments.view']);

        return $user;
    }

    private function deliveryVehicle(string $name = 'Kamyon'): Vehicle
    {
        return Vehicle::factory()->create([
            'name' => $name,
            'is_delivery_vehicle' => true,
        ]);
    }

    public function test_shipment_plan_requires_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('shipment-plan.index'))
            ->assertForbidden();
    }

    public function test_plan_lists_customer_orders_assigned_to_a_delivery_vehicle(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create(['name' => 'Plan Firma']);
        $vehicle = $this->deliveryVehicle('Mavi Kamyon');

        Shipment::factory()->create([
            'client_id' => $client->id,
            'vehicle_id' => $vehicle->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Received,
        ]);

        $this->actingAs($user)
            ->get(route('shipment-plan.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Shipments/Plan')
                ->has('vehicles', 1)
                ->where('vehicles.0.name', 'Mavi Kamyon')
                ->has('vehicles.0.shipments', 1)
                ->where('vehicles.0.shipments.0.client.name', 'Plan Firma'));
    }

    public function test_customer_order_without_a_vehicle_stays_off_the_plan(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create();
        $this->deliveryVehicle();

        Shipment::factory()->create([
            'client_id' => $client->id,
            'vehicle_id' => null,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('shipment-plan.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('vehicles.0.shipments', 0));
    }

    public function test_creating_a_customer_order_with_a_vehicle_shows_it_on_the_plan_and_received_board(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create(['name' => 'Bagli Firma']);
        $product = Product::factory()->create();
        $vehicle = $this->deliveryVehicle();

        $this->actingAs($user)
            ->post(route('shipments.store'), [
                'client_id' => $client->id,
                'ship_type' => ShipmentType::OwnDelivery->value,
                'vehicle_id' => $vehicle->id,
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity_piece' => 2,
                        'unit_price' => 10,
                    ],
                ],
            ])
            ->assertRedirect(route('shipments.index'));

        $this->actingAs($user)
            ->get(route('shipments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('columns.0.shipments', 1)
                ->where('columns.0.shipments.0.client.name', 'Bagli Firma'));

        $this->actingAs($user)
            ->get(route('shipment-plan.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('vehicles.0.shipments', 1)
                ->where('vehicles.0.shipments.0.client.name', 'Bagli Firma'));
    }

    public function test_manual_plan_record_does_not_appear_on_customer_order_boards(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create(['name' => 'Manuel Firma']);
        $vehicle = $this->deliveryVehicle();

        $this->actingAs($user)
            ->post(route('shipment-plan.store'), [
                'client_id' => $client->id,
                'vehicle_id' => $vehicle->id,
                'weight_kg' => 40,
                'notes' => 'Ekstra palet',
            ])
            ->assertRedirect(route('shipment-plan.index'));

        $shipment = Shipment::query()->where('client_id', $client->id)->first();
        $this->assertNotNull($shipment);
        $this->assertTrue($shipment->is_manual);
        $this->assertTrue($shipment->on_shipment_plan);
        $this->assertSame('40.000', $shipment->weight_kg);
        $this->assertSame(0, $shipment->items()->count());

        $this->actingAs($user)
            ->get(route('shipment-plan.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('vehicles.0.shipments', 1)
                ->where('vehicles.0.shipments.0.client.name', 'Manuel Firma')
                ->where('vehicles.0.shipments.0.weight_kg', 40));

        $this->actingAs($user)
            ->get(route('shipments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('columns.0.shipments', 0)
                ->has('columns.1.shipments', 0)
                ->has('columns.2.shipments', 0));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('shipmentTabs.0.shipments', 0));

        $shipment->update(['status' => ShipmentStatus::Archived]);

        $this->actingAs($user)
            ->get(route('shipments.archive'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('shipments.data', 0));
    }

    public function test_removing_a_plan_row_keeps_the_customer_order_on_the_board(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create(['name' => 'Kalan Firma']);
        $vehicle = $this->deliveryVehicle();
        $shipment = Shipment::factory()->create([
            'client_id' => $client->id,
            'vehicle_id' => $vehicle->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Received,
        ]);

        $this->actingAs($user)
            ->post(route('shipment-plan.remove', $shipment))
            ->assertRedirect();

        $this->assertFalse($shipment->refresh()->on_shipment_plan);
        $this->assertSame(ShipmentStatus::Received, $shipment->status);
        $this->assertModelExists($shipment);

        $this->actingAs($user)
            ->get(route('shipment-plan.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('vehicles.0.shipments', 0));

        $this->actingAs($user)
            ->get(route('shipments.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('columns.0.shipments', 1)
                ->where('columns.0.shipments.0.client.name', 'Kalan Firma'));
    }

    public function test_bulk_clear_removes_every_plan_row_for_that_vehicle(): void
    {
        $user = $this->userWithShipmentsPermission();
        $vehicle = $this->deliveryVehicle();
        $otherVehicle = $this->deliveryVehicle('Diger Kamyon');
        $kept = Shipment::factory()->create([
            'client_id' => Client::factory(),
            'vehicle_id' => $otherVehicle->id,
            'user_id' => $user->id,
        ]);
        $cleared = Shipment::factory()->create([
            'client_id' => Client::factory(),
            'vehicle_id' => $vehicle->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('shipment-plan.clear', $vehicle))
            ->assertRedirect();

        $this->assertFalse($cleared->refresh()->on_shipment_plan);
        $this->assertTrue($kept->refresh()->on_shipment_plan);
        $this->assertModelExists($cleared);
    }

    public function test_plan_notes_can_be_updated(): void
    {
        $user = $this->userWithShipmentsPermission();
        $shipment = Shipment::factory()->create([
            'client_id' => Client::factory(),
            'vehicle_id' => $this->deliveryVehicle()->id,
            'user_id' => $user->id,
            'notes' => 'Eski not',
        ]);

        $this->actingAs($user)
            ->patch(route('shipment-plan.update', $shipment), [
                'notes' => 'Kapıya bırak',
            ])
            ->assertRedirect();

        $this->assertSame('Kapıya bırak', $shipment->refresh()->notes);
    }

    public function test_plan_print_lists_the_vehicle_stops(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create([
            'name' => 'Cikti Firma',
            'phone' => '02120000000',
            'address' => 'Depo yani',
        ]);
        $vehicle = $this->deliveryVehicle('Yesil Kamyon');
        Shipment::factory()->manual()->create([
            'client_id' => $client->id,
            'vehicle_id' => $vehicle->id,
            'user_id' => $user->id,
            'weight_kg' => 18.5,
        ]);

        $this->actingAs($user)
            ->get(route('shipment-plan.print', $vehicle))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Shipments/PlanPrint')
                ->where('vehicle.name', 'Yesil Kamyon')
                ->has('shipments', 1)
                ->where('shipments.0.client.name', 'Cikti Firma')
                ->where('shipments.0.weight_kg', 18.5));
    }

    public function test_manual_plan_store_requires_client_and_weight(): void
    {
        $user = $this->userWithShipmentsPermission();
        $vehicle = $this->deliveryVehicle();

        $this->actingAs($user)
            ->from(route('shipment-plan.index'))
            ->post(route('shipment-plan.store'), [
                'vehicle_id' => $vehicle->id,
            ])
            ->assertRedirect(route('shipment-plan.index'))
            ->assertSessionHasErrors([
                'client_id' => 'Firma seçin.',
                'weight_kg' => 'Kilo bilgisi yazın.',
            ]);
    }

    public function test_view_only_user_cannot_add_a_plan_record(): void
    {
        $user = $this->userWithShipmentsPermission(manage: false);
        $client = Client::factory()->create();
        $vehicle = $this->deliveryVehicle();

        $this->actingAs($user)
            ->post(route('shipment-plan.store'), [
                'client_id' => $client->id,
                'vehicle_id' => $vehicle->id,
                'weight_kg' => 12,
            ])
            ->assertForbidden();
    }

    public function test_archived_customer_order_stays_on_the_plan_until_removed(): void
    {
        $user = $this->userWithShipmentsPermission();
        $client = Client::factory()->create(['name' => 'Arsiv Firma']);
        $vehicle = $this->deliveryVehicle();
        Shipment::factory()->create([
            'client_id' => $client->id,
            'vehicle_id' => $vehicle->id,
            'user_id' => $user->id,
            'status' => ShipmentStatus::Archived,
        ]);

        $this->actingAs($user)
            ->get(route('shipment-plan.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('vehicles.0.shipments', 1)
                ->where('vehicles.0.shipments.0.client.name', 'Arsiv Firma'));
    }
}

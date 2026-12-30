<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Http\Requests\Shipments\StoreShipmentPlanRequest;
use App\Http\Requests\Shipments\UpdateShipmentPlanRequest;
use App\Models\Shipment;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShipmentPlanController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Shipment::class);

        $vehicles = Vehicle::query()
            ->where('is_delivery_vehicle', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $shipments = Shipment::query()
            ->with([
                'client:id,name,phone,address',
                'items.product:id,unit_weight_kg',
            ])
            ->listedOnPlan()
            ->whereIn('vehicle_id', $vehicles->pluck('id'))
            ->latest('id')
            ->get()
            ->groupBy('vehicle_id');

        return Inertia::render('Shipments/Plan', [
            'planDate' => now()->format('d.m.Y'),
            'vehicles' => $vehicles
                ->map(fn (Vehicle $vehicle) => [
                    'id' => $vehicle->id,
                    'name' => $vehicle->name,
                    'shipments' => ($shipments->get($vehicle->id) ?? collect())
                        ->map(fn (Shipment $shipment) => $this->planCard($shipment))
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
            'canManage' => $request->user()->can('shipments.manage'),
        ]);
    }

    public function store(StoreShipmentPlanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Shipment::query()->create([
            'client_id' => $data['client_id'],
            'vehicle_id' => $data['vehicle_id'],
            'user_id' => $request->user()->id,
            'status' => ShipmentStatus::Received,
            'ship_date' => now()->toDateString(),
            'notes' => $data['notes'] ?? null,
            'is_manual' => true,
            'on_shipment_plan' => true,
            'weight_kg' => $data['weight_kg'],
        ]);

        return redirect()
            ->route('shipment-plan.index')
            ->with('success', 'Sevkiyat planına kayıt eklendi.');
    }

    public function update(UpdateShipmentPlanRequest $request, Shipment $shipment): RedirectResponse
    {
        abort_unless($shipment->on_shipment_plan, 404);

        $shipment->update([
            'notes' => $request->validated('notes'),
        ]);

        return back()->with('success', 'Sevkiyat açıklaması güncellendi.');
    }

    public function remove(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);
        abort_unless($shipment->on_shipment_plan, 404);

        $shipment->update([
            'on_shipment_plan' => false,
        ]);

        return back()->with('success', 'Kayıt sevkiyat planından kaldırıldı.');
    }

    public function clear(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->authorize('viewAny', Shipment::class);
        abort_unless($request->user()->can('shipments.manage'), 403);
        abort_unless($vehicle->is_delivery_vehicle, 404);

        Shipment::query()
            ->listedOnPlan()
            ->where('vehicle_id', $vehicle->id)
            ->update(['on_shipment_plan' => false]);

        return back()->with('success', 'Aracın sevkiyat planı temizlendi.');
    }

    public function print(Request $request, Vehicle $vehicle): Response
    {
        $this->authorize('viewAny', Shipment::class);
        abort_unless($vehicle->is_delivery_vehicle, 404);

        $shipments = Shipment::query()
            ->with([
                'client:id,name,phone,address',
                'items.product:id,unit_weight_kg',
            ])
            ->listedOnPlan()
            ->where('vehicle_id', $vehicle->id)
            ->latest('id')
            ->get()
            ->map(fn (Shipment $shipment) => $this->planCard($shipment))
            ->values()
            ->all();

        return Inertia::render('Shipments/PlanPrint', [
            'planDate' => now()->format('d.m.Y'),
            'vehicle' => [
                'id' => $vehicle->id,
                'name' => $vehicle->name,
            ],
            'shipments' => $shipments,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function planCard(Shipment $shipment): array
    {
        return [
            'id' => $shipment->id,
            'notes' => $shipment->notes,
            'weight_kg' => $shipment->planWeightKg(),
            'is_manual' => $shipment->is_manual,
            'client' => [
                'name' => $shipment->client?->name,
                'phone' => $shipment->client?->phone,
                'address' => $shipment->client?->address,
            ],
        ];
    }
}

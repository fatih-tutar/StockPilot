<?php

namespace App\Http\Controllers;

use App\Enums\FactoryOrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\ShipmentStatus;
use App\Enums\WorkTaskStatus;
use App\Models\FactoryOrder;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Shipment;
use App\Models\StockMovement;
use App\Models\WorkTask;
use App\Support\AccessRoles;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const int PanelLimit = 24;

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $canViewStock = $user->can('stock.view') || $user->can('stock.manage');
        $columns = AccessRoles::visibleColumns($user);
        $canViewQuotes = $user->can('quotes.view') || $user->can('quotes.manage');
        $canViewShipments = $user->can('shipments.view') || $user->can('shipments.manage');
        $canViewFactoryOrders = $user->can('factory_orders.view') || $user->can('factory_orders.manage');
        $canViewWorkTasks = $user->can('work_tasks.view') || $user->can('work_tasks.manage');

        if ($canViewWorkTasks) {
            WorkTask::rollMonthly();
        }

        return Inertia::render('Dashboard', [
            'panelPageSize' => 4,
            'lowStockProducts' => $canViewStock
                ? $this->lowStockQuery()
                    ->orderBy('quantity_piece')
                    ->limit(self::PanelLimit)
                    ->get(['id', 'name', 'sku', 'quantity_piece', 'quantity_pallet', 'low_stock_threshold'])
                    ->map(fn (Product $product) => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'quantity_piece' => $columns['piece'] ? $product->quantity_piece : null,
                        'quantity_pallet' => $columns['pallet'] ? $product->quantity_pallet : null,
                        'low_stock_threshold' => $product->low_stock_threshold,
                    ])
                    ->values()
                : [],
            'openQuotes' => $canViewQuotes
                ? Quote::query()
                    ->with('client:id,name')
                    ->whereIn('status', [QuoteStatus::Draft, QuoteStatus::Sent])
                    ->latest('quote_date')
                    ->latest('id')
                    ->limit(self::PanelLimit)
                    ->get()
                    ->map(fn (Quote $quote) => [
                        'id' => $quote->id,
                        'number' => $quote->number,
                        'status' => $quote->status->value,
                        'status_label' => $quote->status->label(),
                        'quote_date' => $quote->quote_date?->toDateString(),
                        'total' => (float) $quote->total,
                        'currency' => $quote->currency,
                        'client_name' => $quote->client?->name,
                    ])
                    ->values()
                : [],
            'shipmentTabs' => $canViewShipments
                ? collect(ShipmentStatus::tabs())
                    ->map(fn (ShipmentStatus $status) => [
                        'status' => $status->value,
                        'label' => $status->label(),
                        'shipments' => Shipment::query()
                            ->with(Shipment::boardRelations())
                            ->where('status', $status)
                            ->latest('ship_date')
                            ->latest('id')
                            ->limit(self::PanelLimit)
                            ->get()
                            ->map(fn (Shipment $shipment) => $shipment->toBoardCard())
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all()
                : [],
            'factoryOrderTabs' => $canViewFactoryOrders
                ? collect(FactoryOrderStatus::cases())
                    ->map(fn (FactoryOrderStatus $status) => [
                        'status' => $status->value,
                        'label' => $status->label(),
                        'orders' => FactoryOrder::query()
                            ->with(['sourceFactory:id,name', 'preparedBy:id,name'])
                            ->where('status', $status)
                            ->latest('id')
                            ->limit(self::PanelLimit)
                            ->get()
                            ->map(fn (FactoryOrder $order) => [
                                'id' => $order->id,
                                'factory_name' => $order->sourceFactory?->name,
                                'product_name' => $order->product_name,
                                'quantity' => $order->quantity,
                                'length' => $order->length,
                                'pallet_count' => $order->pallet_count,
                                'due_on' => $order->due_on?->toDateString(),
                                'contact_name' => $order->contact_name,
                                'prepared_by' => $order->preparedBy?->name,
                                'status' => $order->status->value,
                                'status_label' => $order->status->label(),
                            ])
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all()
                : [],
            'recentMovements' => $canViewStock
                ? StockMovement::query()
                    ->with(['product:id,name', 'user:id,name'])
                    ->latest('id')
                    ->limit(self::PanelLimit)
                    ->get()
                    ->map(fn (StockMovement $movement) => [
                        'id' => $movement->id,
                        'type' => $movement->type,
                        'quantity_piece_delta' => $columns['piece'] ? $movement->quantity_piece_delta : null,
                        'quantity_pallet_delta' => $columns['pallet'] ? $movement->quantity_pallet_delta : null,
                        'note' => $movement->note,
                        'created_at' => $movement->created_at?->toDateTimeString(),
                        'product_name' => $movement->product?->name,
                        'user_name' => $movement->user?->name,
                    ])
                    ->values()
                : [],
            'upcomingWorkTasks' => $canViewWorkTasks
                ? WorkTask::query()
                    ->where('status', WorkTaskStatus::Open)
                    ->where(function ($query): void {
                        $query->whereDate('due_on', '<', now()->toDateString())
                            ->orWhereBetween('due_on', [now()->toDateString(), now()->addDays(30)->toDateString()]);
                    })
                    ->orderBy('due_on')
                    ->orderBy('id')
                    ->limit(self::PanelLimit)
                    ->get()
                    ->map(fn (WorkTask $task) => [
                        'id' => $task->id,
                        'title' => $task->title,
                        'due_on' => $task->due_on?->toDateString(),
                        'is_overdue' => $task->due_on !== null && $task->due_on->toDateString() < now()->toDateString(),
                    ])
                    ->values()
                : [],
            'can' => [
                'stock' => $canViewStock,
                'quotes' => $canViewQuotes,
                'shipments' => $canViewShipments,
                'shipments_manage' => $user->can('shipments.manage'),
                'factory_orders' => $canViewFactoryOrders,
                'work_tasks' => $canViewWorkTasks,
            ],
        ]);
    }

    private function lowStockQuery()
    {
        return Product::query()
            ->where('is_active', true)
            ->whereNotNull('low_stock_threshold')
            ->whereColumn('quantity_piece', '<=', 'low_stock_threshold');
    }
}

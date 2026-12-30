<?php

namespace App\Http\Controllers;

use App\Enums\FactoryOrderDestination;
use App\Enums\FactoryOrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\ShipmentStatus;
use App\Enums\WorkTaskStatus;
use App\Models\Factory;
use App\Models\FactoryOrder;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Shipment;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkTask;
use App\Support\AccessRoles;
use App\Support\CategoryColumns;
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
        $canManageStock = $user->can('stock.manage');
        $columns = AccessRoles::visibleColumns($user);
        $canViewQuotes = $user->can('quotes.view') || $user->can('quotes.manage');
        $canViewShipments = $user->can('shipments.view') || $user->can('shipments.manage');
        $canViewFactoryOrders = $user->can('factory_orders.view') || $user->can('factory_orders.manage');
        $canManageFactoryOrders = $user->can('factory_orders.manage');
        $canViewWorkTasks = $user->can('work_tasks.view') || $user->can('work_tasks.manage');

        if ($canViewWorkTasks) {
            WorkTask::rollMonthly();
        }

        return Inertia::render('Dashboard', [
            'panelPageSize' => 4,
            'lowStockProducts' => $canViewStock
                ? $this->lowStockQuery()
                    ->with([
                        'category:id,parent_id',
                        'category.columnDefinitions:id,name',
                        'category.parent:id,parent_id',
                        'category.parent.columnDefinitions:id,name',
                    ])
                    ->orderBy('quantity_piece')
                    ->limit(self::PanelLimit)
                    ->get([
                        'id',
                        'category_id',
                        'name',
                        'sku',
                        'quantity_piece',
                        'quantity_pallet',
                        'warehouse_quantity',
                        'low_stock_threshold',
                        'sale_price',
                        'default_order_quantity',
                        'factory_id',
                    ])
                    ->map(fn (Product $product) => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'quantity_piece' => $columns['piece'] ? $product->quantity_piece : null,
                        'quantity_pallet' => $columns['pallet'] ? $product->quantity_pallet : null,
                        'warehouse_quantity' => $columns['alkop'] ? $product->warehouse_quantity : null,
                        'low_stock_threshold' => $product->low_stock_threshold,
                        'sale_price' => $product->sale_price,
                        'default_order_quantity' => $product->default_order_quantity,
                        'factory_id' => $product->factory_id,
                        'actions' => $this->productRowActions($product, $user),
                    ])
                    ->values()
                : [],
            'factories' => $canViewStock
                ? Factory::query()->orderBy('name')->get(['id', 'name'])
                : [],
            'vehicles' => $canViewStock
                ? Vehicle::query()->orderBy('name')->get(['id', 'name'])
                : [],
            'staff' => $canViewStock
                ? User::query()->orderBy('name')->get(['id', 'name'])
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
                            ->customerOrders()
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
            'factoryOrderDestinations' => $canManageFactoryOrders
                ? FactoryOrderDestination::options()
                : [],
            'factoryOrderTabs' => $canViewFactoryOrders
                ? collect(FactoryOrderStatus::cases())
                    ->map(fn (FactoryOrderStatus $status) => [
                        'status' => $status->value,
                        'label' => $status->label(),
                        'orders' => FactoryOrder::query()
                            ->with(['sourceFactory:id,name', 'preparedBy:id,name'])
                            ->where('status', $status)
                            ->when(
                                $status === FactoryOrderStatus::Received,
                                fn ($query) => $query->latest('updated_at')->latest('id'),
                                fn ($query) => $query->latest('id'),
                            )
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
                'stock_manage' => $canManageStock,
                'quotes' => $canViewQuotes,
                'shipments' => $canViewShipments,
                'shipments_manage' => $user->can('shipments.manage'),
                'factory_orders' => $canViewFactoryOrders,
                'factory_orders_manage' => $canManageFactoryOrders,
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

    /**
     * @return list<string>
     */
    private function productRowActions(Product $product, User $user): array
    {
        $category = $product->category;

        if ($category === null) {
            return [];
        }

        $owner = $category->parent_id === null
            ? $category
            : ($category->parent ?? $category);

        return $owner->columnDefinitions
            ->pluck('name')
            ->filter(fn (string $name): bool => CategoryColumns::allowed($name, $user))
            ->intersect(['offer_button', 'order_button', 'shipment_button', 'edit_button'])
            ->values()
            ->all();
    }
}

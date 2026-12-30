<?php

use App\Http\Controllers\CatalogItemController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CountReportController;
use App\Http\Controllers\CustomerVisitController;
use App\Http\Controllers\CustomOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FactoryController;
use App\Http\Controllers\FactoryOrderController;
use App\Http\Controllers\FactoryOrderFormController;
use App\Http\Controllers\GoodsFlowController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MoldController;
use App\Http\Controllers\OfferListController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentPlanController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StockActivityController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WorkTaskController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile/documents/{medium}', [ProfileController::class, 'downloadDocument'])
        ->name('profile.documents.download');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/quick-access', [ProfileController::class, 'updateQuickAccess'])
        ->name('profile.quick-access');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::resource('categories', CategoryController::class)->only([
        'index', 'store', 'update', 'destroy',
    ]);

    Route::get('products/search', [ProductController::class, 'search'])->name('products.search');
    Route::get('products/{product}/editor', [ProductController::class, 'editor'])->name('products.editor');
    Route::get('products/{product}/activities', [ProductController::class, 'activities'])->name('products.activities');
    Route::resource('products', ProductController::class)->except(['show']);
    Route::get('stock-activities', [StockActivityController::class, 'index'])->name('stock-activities.index');
    Route::post('products/{product}/adjust-stock', [ProductController::class, 'adjust'])
        ->name('products.adjust-stock');
    Route::post('products/{product}/set-stock', [ProductController::class, 'setStock'])
        ->name('products.set-stock');
    Route::post('products/{product}/quote', [ProductController::class, 'quote'])->name('products.quote');
    Route::post('products/{product}/order', [ProductController::class, 'order'])->name('products.order');
    Route::post('products/{product}/ship', [ProductController::class, 'ship'])->name('products.ship');
    Route::get('count-reports', [CountReportController::class, 'index'])->name('count-reports.index');

    Route::get('clients/search', [ClientController::class, 'search'])->name('clients.search');
    Route::resource('clients', ClientController::class)->except(['show']);

    Route::resource('factories', FactoryController::class)->except(['show']);

    Route::get('molds/archive', [MoldController::class, 'archived'])->name('molds.archived');
    Route::post('molds/{mold}/archive', [MoldController::class, 'archive'])->name('molds.archive');
    Route::post('molds/{mold}/unarchive', [MoldController::class, 'unarchive'])->name('molds.unarchive');
    Route::get('molds/{mold}/documents/{medium}', [MoldController::class, 'downloadDocument'])
        ->name('molds.documents.download');
    Route::resource('molds', MoldController::class)->except(['show']);

    Route::get('catalog-items/print', [CatalogItemController::class, 'print'])->name('catalog-items.print');
    Route::post('catalog-items/visibility', [CatalogItemController::class, 'toggleVisibility'])
        ->name('catalog-items.visibility');
    Route::post('catalog-items/{catalog_item}/move', [CatalogItemController::class, 'move'])
        ->name('catalog-items.move');
    Route::delete('catalog-items/{catalog_item}/group', [CatalogItemController::class, 'destroyGroup'])
        ->name('catalog-items.group.destroy');
    Route::get('catalog-items/{catalog_item}/images/{medium}', [CatalogItemController::class, 'downloadImage'])
        ->name('catalog-items.images.download');
    Route::resource('catalog-items', CatalogItemController::class)->except(['show']);

    Route::resource('leaves', LeaveController::class)
        ->except(['show'])
        ->parameters(['leaves' => 'leave']);

    Route::get('goods-flows/report', [GoodsFlowController::class, 'report'])->name('goods-flows.report');
    Route::resource('goods-flows', GoodsFlowController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('factory-orders/form-data', [FactoryOrderController::class, 'formData'])
        ->name('factory-orders.form-data');
    Route::get('factory-orders/{factory_order}/editor', [FactoryOrderController::class, 'editor'])
        ->name('factory-orders.editor');
    Route::post('factory-orders/{factory_order}/receive', [FactoryOrderController::class, 'receive'])
        ->name('factory-orders.receive');
    Route::resource('factory-orders', FactoryOrderController::class)->except(['show']);
    Route::resource('factory-order-forms', FactoryOrderFormController::class)->only(['index', 'store', 'show', 'destroy']);

    Route::get('vehicles/{vehicle}/documents/{medium}', [VehicleController::class, 'downloadDocument'])
        ->name('vehicles.documents.download');
    Route::resource('vehicles', VehicleController::class)->except(['show']);

    Route::post('custom-orders/{custom_order}/close', [CustomOrderController::class, 'close'])
        ->name('custom-orders.close');
    Route::post('custom-orders/{custom_order}/reopen', [CustomOrderController::class, 'reopen'])
        ->name('custom-orders.reopen');
    Route::resource('custom-orders', CustomOrderController::class)->except(['show']);

    Route::post('customer-visits/categories', [CustomerVisitController::class, 'storeCategory'])
        ->name('customer-visits.categories.store');
    Route::put('customer-visits/categories/{customer_visit_category}', [CustomerVisitController::class, 'updateCategory'])
        ->name('customer-visits.categories.update');
    Route::delete('customer-visits/categories/{customer_visit_category}', [CustomerVisitController::class, 'destroyCategory'])
        ->name('customer-visits.categories.destroy');
    Route::resource('customer-visits', CustomerVisitController::class)->except(['show']);

    Route::resource('work-tasks', WorkTaskController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('staff/{staff}/documents/{medium}', [StaffController::class, 'downloadDocument'])
        ->name('staff.documents.download');
    Route::resource('staff', StaffController::class)->except(['show']);
    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    Route::get('organization/{organization_member}/photo', [OrganizationController::class, 'photo'])
        ->name('organization.photo');
    Route::get('organization', [OrganizationController::class, 'index'])->name('organization.index');
    Route::post('organization', [OrganizationController::class, 'update'])->name('organization.update');

    Route::resource('quotes', QuoteController::class)->except(['show']);

    Route::get('offer-lists/archive', [OfferListController::class, 'archive'])->name('offer-lists.archive');
    Route::post('offer-lists/{offer_list_entry}/archive-positive', [OfferListController::class, 'archivePositive'])->name('offer-lists.archive-positive');
    Route::post('offer-lists/{offer_list_entry}/archive-negative', [OfferListController::class, 'archiveNegative'])->name('offer-lists.archive-negative');
    Route::post('offer-lists/{offer_list_entry}/restore', [OfferListController::class, 'restore'])->name('offer-lists.restore');
    Route::resource('offer-lists', OfferListController::class)
        ->except(['show'])
        ->parameters(['offer-lists' => 'offer_list_entry']);

    Route::get('shipments/create-data', [ShipmentController::class, 'createData'])
        ->name('shipments.create-data');
    Route::get('shipments/archive', [ShipmentController::class, 'archive'])
        ->name('shipments.archive');
    Route::get('shipments/invoiced-list', [ShipmentController::class, 'invoicedList'])
        ->name('shipments.invoiced-list');
    Route::get('shipment-plan', [ShipmentPlanController::class, 'index'])
        ->name('shipment-plan.index');
    Route::post('shipment-plan', [ShipmentPlanController::class, 'store'])
        ->name('shipment-plan.store');
    Route::patch('shipment-plan/{shipment}', [ShipmentPlanController::class, 'update'])
        ->name('shipment-plan.update');
    Route::post('shipment-plan/{shipment}/remove', [ShipmentPlanController::class, 'remove'])
        ->name('shipment-plan.remove');
    Route::post('shipment-plan/vehicles/{vehicle}/clear', [ShipmentPlanController::class, 'clear'])
        ->name('shipment-plan.clear');
    Route::get('shipment-plan/vehicles/{vehicle}/print', [ShipmentPlanController::class, 'print'])
        ->name('shipment-plan.print');
    Route::get('shipments/{shipment}/editor', [ShipmentController::class, 'editor'])
        ->name('shipments.editor');
    Route::get('shipments/{shipment}/print', [ShipmentController::class, 'print'])
        ->name('shipments.print');
    Route::patch('shipments/{shipment}/status', [ShipmentController::class, 'updateStatus'])
        ->name('shipments.status');
    Route::resource('shipments', ShipmentController::class)->except(['show']);
});

require __DIR__.'/auth.php';

<?php

use App\Http\Controllers\Api\Admin\AdminDashoardController;
use App\Http\Controllers\Api\Admin\AuditController;
use App\Http\Controllers\Api\Admin\BrandingColorController;
use App\Http\Controllers\Api\Admin\BrandingDataApiController;
use App\Http\Controllers\Api\Admin\CartController;
use App\Http\Controllers\Api\Admin\CategoryApiController;
use App\Http\Controllers\Api\Admin\ClientApiController;
use App\Http\Controllers\Api\Admin\FailedAuditLogsController;
use App\Http\Controllers\Api\Admin\FamilleApiController;
use App\Http\Controllers\Api\Admin\InventoryController;
use App\Http\Controllers\Api\Admin\InventoryDetailsController;
use App\Http\Controllers\Api\Admin\InvoiceController;
use App\Http\Controllers\Api\Admin\InvoiceSettingsDataApiController;
use App\Http\Controllers\Api\Admin\MouvementController;
use App\Http\Controllers\Api\Admin\OrderController;
use App\Http\Controllers\Api\Admin\ProduitApiController;
use App\Http\Controllers\Api\Admin\RolePermission\AdminRolePermissionController;
use App\Http\Controllers\Api\Admin\RolePermission\PermissionController;
use App\Http\Controllers\Api\Admin\RolePermission\RoleController;
use App\Http\Controllers\Api\Admin\SupplyerApiController;
use App\Http\Controllers\Api\Admin\UserApiController;
use App\Http\Controllers\Api\Synchron\SynchAllTablesController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'admin', 'middleware' => ['auth:sanctum']], function () {
    Route::get('/dashboard', [AdminDashoardController::class, 'dashboard']);
    Route::get('/sales-buys-periodly-data', [AdminDashoardController::class, 'getSalesAndBuysDataPeriodly']);
    Route::get('/produits-top10-best-selling', [AdminDashoardController::class, 'getTop10BestSellingDataPeriodly']);
    Route::get('/total-amount-sale-periodly', [AdminDashoardController::class, 'getTotalAmountSalePeriodly']);
    // outOfstock products
    Route::get('/produits-out-of-stock', [ProduitApiController::class, 'getOutOfStockProducts']);
    // low stock products
    Route::get('/produits-low-stock', [ProduitApiController::class, 'getLowStockProducts']);
    Route::get('produits-export', [ProduitApiController::class, 'export']);

    // crud
    Route::resource('produits', ProduitApiController::class)
        ->except(['create', 'edit'])
        ->middlewareFor(['index', 'show'], 'can:products.view')
        ->middlewareFor('store', 'can:products.create')
        ->middlewareFor('update', 'can:products.edit')
        ->middlewareFor('destroy', 'can:products.delete');
    Route::get('total-products-quantity-by-family', [ProduitApiController::class, 'getTotalProductsQuantityByFamily']);
    Route::post('produits/import', [ProduitApiController::class, 'import'])->middleware('can:products.import');
    Route::put('produits/update-unit/{id}', [ProduitApiController::class, 'updateUnit'])->middleware('can:products.edit');
    Route::resource('users', UserApiController::class)
        ->except(['create', 'edit'])
        ->middlewareFor(['index', 'show'], 'can:users.view')
        ->middlewareFor('store', 'can:users.create')
        ->middlewareFor('update', 'can:users.edit')
        ->middlewareFor('destroy', 'can:users.delete');
    Route::get('clients-export', [ClientApiController::class, 'export']);
    Route::resource('clients', ClientApiController::class)
        ->except(['create', 'edit'])
        ->middlewareFor(['index', 'show'], 'can:clients.view')
        ->middlewareFor('store', 'can:clients.create')
        ->middlewareFor('update', 'can:clients.edit')
        ->middlewareFor('destroy', 'can:clients.delete');
    Route::resource('familles', FamilleApiController::class)
        ->except(['create', 'edit'])
        ->middlewareFor(['index', 'show'], 'can:familles.view')
        ->middlewareFor('store', 'can:familles.create')
        ->middlewareFor('update', 'can:familles.edit')
        ->middlewareFor('destroy', 'can:familles.delete');
    Route::resource('supplyers', SupplyerApiController::class)
        ->except(['create', 'edit'])
        ->middlewareFor(['index', 'show'], 'can:supplyers.view')
        ->middlewareFor('store', 'can:supplyers.create')
        ->middlewareFor('update', 'can:supplyers.edit')
        ->middlewareFor('destroy', 'can:supplyers.delete');
    Route::resource('category', CategoryApiController::class)
        ->except(['create', 'edit'])
        ->middlewareFor(['index', 'show'], 'can:categories.view')
        ->middlewareFor('store', 'can:categories.create')
        ->middlewareFor('update', 'can:categories.edit')
        ->middlewareFor('destroy', 'can:categories.delete');

    Route::get('get-brandcolors', [BrandingColorController::class, 'index']);
    Route::post('save-brandcolors', [BrandingColorController::class, 'storeOrUpdate']);
    Route::get('get-brand-info', [BrandingDataApiController::class, 'index']);
    Route::post('save-brand-info', [BrandingDataApiController::class, 'storeOrUpdate']);
    Route::get('get-invoice-info', [InvoiceSettingsDataApiController::class, 'index']);
    Route::post('save-invoice-info', [InvoiceSettingsDataApiController::class, 'storeOrUpdate']);

    // mouvement
    Route::resource('mouvements', MouvementController::class)
        ->except(['create', 'edit'])
        ->middlewareFor(['index', 'show'], 'can:mouvements.view')
        ->middlewareFor('store', 'can:mouvements.create')
        ->middlewareFor(['update', 'destroy'], 'can:mouvements.ajust');
    Route::get('mouvements-by-product-after-or-equal-last-inventory/{product_id}/{inventaireId}', [MouvementController::class, 'mouvementsByProductAfterOrEqualLastInventory']);
    Route::get('mouvements-after-or-equal-last-inventory/{inventaireId}', [MouvementController::class, 'allMouvementsAfterOrEqualLastInventory']);
    Route::get('mouvements-by-product/{product_id}', [MouvementController::class, 'mouvementsByProduct']);
    Route::get('mouvements-export', [MouvementController::class, 'export']);

    // order
    // 'update' est exclu : OrderController n'a jamais implémenté cette
    // méthode (les modifications passent par orders-update-status et
    // assign-order-to-client ci-dessous) — la route resource la déclarait
    // quand même, ce qui aurait provoqué une erreur fatale si jamais appelée.
    Route::resource('orders', OrderController::class)
        ->except(['create', 'edit', 'update'])
        ->middlewareFor(['index', 'show'], 'can:orders.view')
        ->middlewareFor('store', 'can:orders.create')
        ->middlewareFor('destroy', 'can:orders.cancel');
    Route::get('orders-export', [OrderController::class, 'export']);
    Route::get('orders-ref/{ref}', [OrderController::class, 'getByRef']);
    Route::post('orders-update-status/{id}', [OrderController::class, 'updateStatus']);
    // assogn order to client
    Route::post('assign-order-to-client/{order_id}', [OrderController::class, 'assignClient']);

    // invoice
    Route::group(['prefix' => 'invoices'], function () {
        Route::get('/', [InvoiceController::class, 'index']);
        Route::get('by-sale-id/{saleId}', [InvoiceController::class, 'getInvoiceBySaleId']);
        Route::get('{id}', [InvoiceController::class, 'show']);
        Route::post('store', [InvoiceController::class, 'store']);
        Route::post('direct-sell', [InvoiceController::class, 'directSell']);
        Route::post('proforma', [InvoiceController::class, 'storeProforma']);
        Route::post('empty-invoice', [InvoiceController::class, 'emptyInvoice']);
        Route::post('proforma/copy/{id}', [InvoiceController::class, 'copyInvoiceProforma']);
        Route::put('proforma/update/{id}', [InvoiceController::class, 'updateInvoiceProforma']);
        Route::delete('delete/{id}', [InvoiceController::class, 'destroy']);
    });
    Route::get('invoices-export', [InvoiceController::class, 'export']);

    // inventory
    Route::resource('inventory', InventoryController::class)
        ->except(['create', 'edit'])
        ->middlewareFor(['index', 'show'], 'can:inventory.view')
        ->middlewareFor('store', 'can:inventory.create')
        ->middlewareFor('update', 'can:inventory.edit')
        ->middlewareFor('destroy', 'can:inventory.delete');
    Route::get('/inventory/details/{id}', [InventoryDetailsController::class, 'index']);
    Route::put('/inventory/inventory/{id}/{detail_id}', [InventoryDetailsController::class, 'detailsInventory']);
    Route::put('/inventory/close/{id}', [InventoryController::class, 'close']);
    Route::put('/inventory/{id}/reopen', [InventoryController::class, 'reopen']);
    Route::get('/inventory/report/{id}', [InventoryController::class, 'report']);
    Route::get('inventory-export', [InventoryController::class, 'export']);

    // admin
    Route::get('admin-roles/{id}', [AdminRolePermissionController::class, 'roles'])->middleware('can:roles.view');
    Route::get('admin-permissions/{id}', [AdminRolePermissionController::class, 'permissions'])->middleware('can:permissions.view');
    Route::put('update-admin-roles/{id}', [AdminRolePermissionController::class, 'updateRoles'])->middleware('can:roles.edit');
    // Route::put('update-admin-permissions/{id}', [AdminRolePermissionController::class, 'updatePermissions']);

    Route::post('/synchron-all-tables', [SynchAllTablesController::class, 'synchronAllTables']);
    Route::get('/last-synchron-all-tables', [SynchAllTablesController::class, 'index']);
    // role permissions
    Route::resource('roles', RoleController::class)
        ->except(['create'])
        ->middlewareFor(['index', 'show', 'edit'], 'can:roles.view')
        ->middlewareFor(['store', 'update', 'destroy'], 'can:roles.edit');
    Route::resource('permissions', PermissionController::class)
        ->except(['create'])
        ->middlewareFor('index', 'can:permissions.view')
        ->middlewareFor(['store', 'update', 'destroy'], 'can:roles.edit');

    // audit
    Route::get('audit-logs', [AuditController::class, 'index']);
    Route::delete('audit-logs', [AuditController::class, 'destroyByFilter']);
    Route::delete('audit-logs/{id}', [AuditController::class, 'destroy']);
    Route::resource('cart', CartController::class)->except(['create', 'edit']);
    Route::get('failed-audit-logs', [FailedAuditLogsController::class, 'index']);
    Route::delete('failed-audit-logs/{id}', [FailedAuditLogsController::class, 'destroy']);
    Route::post('failed-audit-logs/{id}/retry', [FailedAuditLogsController::class, 'retry']);
});

<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CashLedgerController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DealerController;
use App\Http\Controllers\ExchangeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\ImeiController;
use App\Http\Controllers\InsightController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MomoSaleController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfitController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\WeeklyReportController;
use Illuminate\Support\Facades\Route;

$register = function () {
    require __DIR__.'/auth.php';

    Route::get('/brand/logo', [SettingController::class, 'logo'])->name('brand.logo');
    Route::post('/paystack/webhook', [SmsController::class, 'webhook'])->name('paystack.webhook');

    Route::middleware(['auth', 'active'])->group(function () {
        Route::get('/dashboard', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
        Route::get('/guide', GuideController::class)->middleware('permission:guide.view')->name('guide');
        Route::post('/branch/switch', [BranchController::class, 'switch'])->name('branch.switch');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::middleware('permission:pos.access')->group(function () {
            Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
            Route::get('/pos/search', [PosController::class, 'search'])->name('pos.search');
            Route::get('/pos/customers', [PosController::class, 'customers'])->name('pos.customers');
            Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
        });

        Route::middleware('permission:sales.view|sales.own')->group(function () {
            Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
            Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
            Route::get('/sales/{sale}/pdf', [SaleController::class, 'pdf'])->name('sales.pdf');
        });

        Route::middleware('permission:sales.edit')->group(function () {
            Route::get('/sales/{sale}/edit', [SaleController::class, 'edit'])->name('sales.edit');
            Route::put('/sales/{sale}', [SaleController::class, 'update'])->name('sales.update');
        });

        Route::middleware('permission:products.manage')->group(function () {
            Route::post('/products/import', [ExchangeController::class, 'upload'])->defaults('type', 'products')->name('products.import');
            Route::get('/products/import/{token}', [ExchangeController::class, 'map'])->defaults('type', 'products')->name('products.import.map');
            Route::post('/products/import/{token}', [ExchangeController::class, 'commit'])->defaults('type', 'products')->name('products.import.commit');
            Route::get('/products/template', [ProductController::class, 'template'])->name('products.template');
            Route::get('/products/trash', [ProductController::class, 'trash'])->name('products.trash');
            Route::post('/products/{product}/restore', [ProductController::class, 'restore'])->name('products.restore');
            Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
            Route::post('/products', [ProductController::class, 'store'])->name('products.store');
            Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
            Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        });
        Route::middleware('permission:products.view')->group(function () {
            Route::get('/products/export', [ExchangeController::class, 'export'])->defaults('type', 'products')->name('products.export');
            Route::get('/products', [ProductController::class, 'index'])->name('products.index');
            Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
        });

        Route::middleware('permission:suppliers.view')->group(function () {
            Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
            Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
        });
        Route::middleware('permission:suppliers.manage')->group(function () {
            Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
            Route::post('/purchases/{purchase}/returns', [PurchaseController::class, 'returnToSupplier'])->name('purchases.returns.store');
            Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
            Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
            Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
            Route::post('/suppliers/{supplier}/payments', [SupplierController::class, 'payment'])->name('suppliers.payments.store');
        });

        Route::middleware('permission:inventory.view')->group(function () {
            Route::get('/inventory/export', [ExchangeController::class, 'export'])->defaults('type', 'inventory')->name('inventory.export');
            Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
            Route::get('/inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
            Route::get('/inventory/purchases', [InventoryController::class, 'purchases'])->name('inventory.purchases');
            Route::get('/inventory/purchases/{purchase}', [InventoryController::class, 'showPurchase'])->name('inventory.purchases.show');
            Route::get('/inventory/units', [InventoryController::class, 'units'])->name('inventory.units');
        });
        Route::middleware('permission:inventory.manage')->group(function () {
            Route::post('/inventory/import', [ExchangeController::class, 'upload'])->defaults('type', 'inventory')->name('inventory.import');
            Route::get('/inventory/import/{token}', [ExchangeController::class, 'map'])->defaults('type', 'inventory')->name('inventory.import.map');
            Route::post('/inventory/import/{token}', [ExchangeController::class, 'commit'])->defaults('type', 'inventory')->name('inventory.import.commit');
            Route::get('/inventory/stock-in', [InventoryController::class, 'create'])->name('inventory.stock-in');
            Route::post('/inventory/stock-in', [InventoryController::class, 'store'])->name('inventory.stock-in.store');
            Route::get('/inventory/adjust', [InventoryController::class, 'adjustForm'])->name('inventory.adjust');
            Route::post('/inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust.store');
            Route::post('/inventory/units/{unit}/returned', [InventoryController::class, 'markReturned'])->name('inventory.units.returned');
            Route::post('/inventory/units/{unit}/restock', [InventoryController::class, 'restock'])->name('inventory.units.restock');
        });

        Route::middleware('permission:customers.view')->group(function () {
            Route::get('/customers/export', [ExchangeController::class, 'export'])->defaults('type', 'customers')->name('customers.export');
            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        });
        Route::middleware('permission:customers.manage')->group(function () {
            Route::post('/customers/import', [ExchangeController::class, 'upload'])->defaults('type', 'customers')->name('customers.import');
            Route::get('/customers/import/{token}', [ExchangeController::class, 'map'])->defaults('type', 'customers')->name('customers.import.map');
            Route::post('/customers/import/{token}', [ExchangeController::class, 'commit'])->defaults('type', 'customers')->name('customers.import.commit');
            Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
            Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
            Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
            Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
            Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
            Route::post('/customers/{customer}/payments', [CustomerController::class, 'payment'])->name('customers.payments.store');
        });
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->middleware('permission:customers.view')->name('customers.show');

        Route::middleware('permission:expenses.manage')->group(function () {
            Route::get('/expenses/export', [ExchangeController::class, 'export'])->defaults('type', 'expenses')->name('expenses.export');
            Route::post('/expenses/import', [ExchangeController::class, 'upload'])->defaults('type', 'expenses')->name('expenses.import');
            Route::get('/expenses/import/{token}', [ExchangeController::class, 'map'])->defaults('type', 'expenses')->name('expenses.import.map');
            Route::post('/expenses/import/{token}', [ExchangeController::class, 'commit'])->defaults('type', 'expenses')->name('expenses.import.commit');
            Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
            Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
            Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
            Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
            Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        });

        Route::middleware('permission:staff.view')->group(function () {
            Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        });
        Route::middleware('permission:staff.manage')->group(function () {
            Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
            Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
            Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
            Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
            Route::patch('/staff/{staff}/active', [StaffController::class, 'toggle'])->name('staff.toggle');
        });

        Route::middleware('permission:reports.view')->group(function () {
            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
            Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
            Route::get('/reports/expenses', [ReportController::class, 'expenses'])->name('reports.expenses');
            Route::get('/reports/profit', [ReportController::class, 'profit'])->name('reports.profit');
            Route::get('/reports/{type}/export', [ReportController::class, 'export'])->name('reports.export');
        });

        Route::middleware('permission:transfers.manage')->group(function () {
            Route::get('/transfers', [TransferController::class, 'index'])->name('transfers.index');
            Route::get('/transfers/create', [TransferController::class, 'create'])->name('transfers.create');
            Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
            Route::get('/transfers/{transfer}', [TransferController::class, 'show'])->name('transfers.show');
            Route::post('/transfers/{transfer}/dispatch', [TransferController::class, 'dispatch'])->name('transfers.dispatch');
            Route::post('/transfers/{transfer}/receive', [TransferController::class, 'receive'])->name('transfers.receive');
        });

        Route::middleware('permission:weekly.view')->group(function () {
            Route::get('/weekly', [WeeklyReportController::class, 'index'])->name('weekly.index');
            Route::get('/weekly/pdf', [WeeklyReportController::class, 'pdf'])->name('weekly.pdf');
        });

        Route::get('/profit', [ProfitController::class, 'index'])->middleware('permission:profit.view')->name('profit.index');

        Route::middleware('permission:cash.manage')->group(function () {
            Route::get('/cash', [CashLedgerController::class, 'index'])->name('cash.index');
            Route::post('/cash', [CashLedgerController::class, 'store'])->name('cash.store');
        });

        Route::get('/insights', [InsightController::class, 'index'])->middleware('permission:insights.view')->name('insights.index');

        Route::middleware('permission:momo.manage')->group(function () {
            Route::get('/momo', [MomoSaleController::class, 'index'])->name('momo.index');
            Route::post('/momo', [MomoSaleController::class, 'store'])->name('momo.store');
        });

        Route::get('/imei', [ImeiController::class, 'index'])->middleware('permission:imei.view')->name('imei.index');

        Route::middleware('permission:dealers.manage')->group(function () {
            Route::post('/dealers/import', [ExchangeController::class, 'upload'])->defaults('type', 'dealers')->name('dealers.import');
            Route::get('/dealers/import/{token}', [ExchangeController::class, 'map'])->defaults('type', 'dealers')->name('dealers.import.map');
            Route::post('/dealers/import/{token}', [ExchangeController::class, 'commit'])->defaults('type', 'dealers')->name('dealers.import.commit');
            Route::get('/dealers/create', [DealerController::class, 'create'])->name('dealers.create');
            Route::post('/dealers', [DealerController::class, 'store'])->name('dealers.store');
            Route::get('/dealers/{dealer}/edit', [DealerController::class, 'edit'])->name('dealers.edit');
            Route::put('/dealers/{dealer}', [DealerController::class, 'update'])->name('dealers.update');
            Route::delete('/dealers/{dealer}', [DealerController::class, 'destroy'])->name('dealers.destroy');
            Route::post('/dealers/{dealer}/supply', [DealerController::class, 'supply'])->name('dealers.supply');
            Route::post('/dealers/{dealer}/payments', [DealerController::class, 'payment'])->name('dealers.payments.store');
            Route::post('/dealers/{dealer}/items/{item}/return', [DealerController::class, 'returnItem'])->name('dealers.items.return');
        });
        Route::middleware('permission:dealers.view')->group(function () {
            Route::get('/dealers/export', [ExchangeController::class, 'export'])->defaults('type', 'dealers')->name('dealers.export');
            Route::get('/dealers', [DealerController::class, 'index'])->name('dealers.index');
            Route::get('/dealers/{dealer}', [DealerController::class, 'show'])->name('dealers.show');
        });

        Route::get('/activity', [ActivityController::class, 'index'])->middleware('permission:activity.view')->name('activity.index');

        Route::middleware('permission:sms.manage')->group(function () {
            Route::get('/sms', [SmsController::class, 'index'])->name('sms.index');
            Route::post('/sms/buy', [SmsController::class, 'buy'])->name('sms.buy');
            Route::post('/sms/paystack/confirm', [SmsController::class, 'confirm'])->name('sms.paystack.confirm');
            Route::get('/sms/paystack/callback', [SmsController::class, 'callback'])->name('sms.paystack.callback');
            Route::put('/sms/keys', [SmsController::class, 'keys'])->name('sms.keys');
            Route::post('/sms/test', [SmsController::class, 'test'])->name('sms.test');
        });

        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/settings/empty', [SettingController::class, 'empty'])->name('settings.empty');
            Route::get('/settings/backup', [SettingController::class, 'backup'])->name('settings.backup');
            Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
            Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        });
    });
};

$base = config('zento.base_path');

if ($base) {
    Route::prefix($base)->group($register);
} else {
    $register();
}

<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserAdministrationController;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\WarehouseFlowController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\AssemblyController;
use App\Http\Controllers\ScrapController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\AdminSettingsController;


// Route Publik (Login & Lupa Kata Sandi)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::get('/lupa-kata-sandi', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/lupa-kata-sandi', [AuthController::class, 'sendResetLink'])->name('password.email');

Route::post('/brand/switch', function () {
    $validated = request()->validate([
        'brand' => ['required', 'string', 'max:100'],
    ]);

    session(['active_brand' => $validated['brand']]);

    return back()->with('success', 'Brand aktif berhasil diubah ke: ' . $validated['brand']);
})->name('brand.switch');
Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
Route::get('/brands/{brand}', [BrandController::class, 'show'])->name('brands.show');
Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');



// Route Terproteksi (Wajib Login & Akun Aktif)
Route::middleware(['auth', 'active.user'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));

    // Dynamic Sidebar Notification Badges
Route::get('/sidebar-badges', function (
    \App\Services\SidebarBadgeService $badgeService
) {
    return response()->json(
        $badgeService->counts()
    );
})->name('sidebar.badges');

    Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');

Route::get('/dashboard/export', [DashboardController::class, 'export'])
    ->name('dashboard.export');

    Route::get('/stok', [InventoryController::class, 'index'])->name('stok');
Route::post('/stok', [InventoryController::class, 'store'])->name('stok.store');
Route::get('/stok/export-csv', [InventoryController::class, 'exportCsv'])->name('stok.export-csv');
Route::get('/stok/template-csv', [InventoryController::class, 'downloadTemplateCsv'])->name('stok.template-csv');
Route::post('/stok/import-csv', [InventoryController::class, 'importCsv'])->name('stok.import-csv');

// Halaman Detail Barang SKU, Harga/HPP & Assembly
Route::get('/stok/{item}', [InventoryController::class, 'show'])->name('stok.show');
Route::patch('/stok/{item}/pricing', [InventoryController::class, 'updatePricing'])->name('stok.pricing');
Route::post('/stok/{item}/assemblies', [InventoryController::class, 'storeAssembly'])->name('stok.assemblies.store');
Route::delete('/stok/{item}/assemblies/{assembly}', [InventoryController::class, 'destroyAssembly'])->name('stok.assemblies.destroy');
Route::post('/stok/{item}/assemblies/build', [InventoryController::class, 'buildAssembly'])->name('stok.assemblies.build');

Route::put('/stok/{item}', [InventoryController::class, 'update'])->name('stok.update');
Route::delete('/stok/{item}', [InventoryController::class, 'destroy'])->name('stok.destroy');

// WAREHOUSE STOCK ADJUSTMENT
Route::post(
    '/stok/{item}/warehouse-adjustment',
    [InventoryController::class, 'adjustWarehouseStock']
)->name('stok.warehouse-adjustment');

// WAREHOUSE MANAGEMENT
Route::get('/warehouses', [WarehouseController::class, 'index'])
    ->name('warehouses.index');

Route::post('/warehouses', [WarehouseController::class, 'store'])
    ->name('warehouses.store');

Route::get('/warehouses/{warehouse}', [WarehouseController::class, 'show'])
    ->name('warehouses.show');

Route::put('/warehouses/{warehouse}', [WarehouseController::class, 'update'])
    ->name('warehouses.update');

Route::delete('/warehouses/{warehouse}', [WarehouseController::class, 'destroy'])
    ->name('warehouses.destroy');

    // Barang Masuk (Inbound)
Route::get('/barang-masuk', [WarehouseFlowController::class, 'inboundIndex'])->name('barang-masuk');
Route::post('/barang-masuk', [WarehouseFlowController::class, 'inboundStore'])->name('barang-masuk.store');
Route::patch('/barang-masuk/{inbound}/status', [WarehouseFlowController::class, 'inboundUpdateStatus'])->name('barang-masuk.status');

    // Barang Keluar (Outbound)
Route::get('/barang-keluar', [WarehouseFlowController::class, 'outboundIndex'])->name('barang-keluar');
Route::post('/barang-keluar', [WarehouseFlowController::class, 'outboundStore'])->name('barang-keluar.store');
Route::patch('/barang-keluar/{outbound}/status', [WarehouseFlowController::class, 'outboundUpdateStatus'])->name('barang-keluar.status');

    // Pengiriman & Armada
Route::get('/pengiriman-armada', [WarehouseFlowController::class, 'shipmentIndex'])->name('pengiriman');
Route::post('/pengiriman-armada', [WarehouseFlowController::class, 'shipmentStore'])->name('pengiriman-armada.store');
Route::patch('/pengiriman-armada/{shipment}/status', [WarehouseFlowController::class, 'shipmentUpdateStatus'])->name('pengiriman-armada.status');
Route::patch('/armada/{fleet}/status', [WarehouseFlowController::class, 'fleetUpdateStatus'])->name('armada.status');

    Route::get('/laporan', fn () => view('laporan'))->name('laporan');

    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('pengaturan');
    Route::put('/pengaturan/profil', [SettingsController::class, 'updateProfile'])->name('pengaturan.profile');
    Route::put('/pengaturan/password', [SettingsController::class, 'updatePassword'])->name('pengaturan.password');
    Route::put('/pengaturan/tampilan', [SettingsController::class, 'updateAppearance'])->name('pengaturan.appearance');

    Route::get('/user-administration', [UserAdministrationController::class, 'index'])
        ->name('user-administration');
    Route::post('/user-administration', [UserAdministrationController::class, 'store'])
        ->name('user-administration.store');
    Route::patch('/user-administration/{user}/toggle-status', [UserAdministrationController::class, 'toggleStatus'])
        ->name('user-administration.toggle-status');

    Route::post('/notifications/{log}/read', function (ActivityLog $log) {
        $log->update(['is_read' => true]);
        return response()->json(['ok' => true]);
    })->name('notifications.read');

    Route::post('/notifications/read-all', function () {
        ActivityLog::where('is_read', false)->update(['is_read' => true]);
        return response()->json(['ok' => true]);
    })->name('notifications.read-all');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ASSEMBLY LOG
Route::get('/assembly-log', [AssemblyController::class, 'index'])
    ->name('assembly.index');

Route::post('/assembly-log', [AssemblyController::class, 'store'])
    ->name('assembly.store');

// SCRAP MANAGEMENT
Route::get('/scrap', [ScrapController::class, 'index'])
    ->name('scrap.index');

Route::post('/scrap', [ScrapController::class, 'store'])
    ->name('scrap.store');

Route::patch('/scrap/{scrap}/approve', [ScrapController::class, 'approve'])
    ->name('scrap.approve');

Route::patch('/scrap/{scrap}/reject', [ScrapController::class, 'reject'])
    ->name('scrap.reject');

    // ADMIN SETTINGS
Route::get('/admin-settings', [AdminSettingsController::class, 'index'])
    ->name('admin-settings.index');

Route::post('/admin-settings/categories', [AdminSettingsController::class, 'store'])
    ->name('admin-settings.categories.store');

Route::put('/admin-settings/categories/{category}', [AdminSettingsController::class, 'update'])
    ->name('admin-settings.categories.update');

Route::delete('/admin-settings/categories/{category}', [AdminSettingsController::class, 'destroy'])
    ->name('admin-settings.categories.destroy');

// RETURN MANAGEMENT
Route::get('/returns', [ReturnController::class, 'index'])
    ->name('returns.index');

Route::post('/returns', [ReturnController::class, 'store'])
    ->name('returns.store');

Route::patch('/returns/{return}/customer-review', [ReturnController::class, 'reviewCustomer'])
    ->name('returns.customer-review');

Route::patch('/returns/{return}/supplier-review', [ReturnController::class, 'reviewSupplier'])
    ->name('returns.supplier-review');

Route::patch('/returns/{return}/supplier-post', [ReturnController::class, 'postSupplier'])
    ->name('returns.supplier-post');
});
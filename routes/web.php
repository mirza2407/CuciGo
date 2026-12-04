<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderPrintController;
use App\Http\Controllers\Owner\AdminController as OwnerAdminController;
use App\Http\Controllers\Owner\OrderController as OwnerOrderController;
use App\Http\Controllers\Owner\ReportController as OwnerReportController;
use App\Http\Controllers\Owner\ServiceController as OwnerServiceController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\TrackingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (Request $request) => redirect()->route(
    $request->user()?->dashboardRoute() ?? 'login'
))->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::middleware('throttle:oauth')->prefix('auth/google')->name('google.')->group(function (): void {
        Route::get('/redirect', [AuthController::class, 'redirectToGoogle'])->name('redirect');
        Route::get('/callback', [AuthController::class, 'googleCallback'])->name('callback');
    });
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('throttle:tracking')->group(function (): void {
    Route::get('/track/{token}', [TrackingController::class, 'show'])->name('track');
    Route::get('/track/{token}/qr.png', [TrackingController::class, 'image'])->name('track.qr');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function (): void {
    require __DIR__.'/admin-operations.php';

    Route::get('/scan', [ScanController::class, 'index'])->name('scan');
    Route::post('/scan', [ScanController::class, 'resolve'])->middleware('throttle:40,1')->name('scan.resolve');
    Route::get('/orders/{order}/receipt', [OrderPrintController::class, 'receipt'])->name('orders.receipt');
    Route::get('/orders/{order}/label', [OrderPrintController::class, 'label'])->name('orders.label');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/retry', [NotificationController::class, 'retry'])->name('notifications.retry');
});

Route::prefix('owner')->name('owner.')->middleware(['auth', 'role:owner'])->group(function (): void {
    Route::get('/dashboard', [OwnerReportController::class, 'dashboard'])->name('dashboard');
    Route::get('/reports', [OwnerReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/excel', [OwnerReportController::class, 'excel'])->name('reports.excel');
    Route::get('/reports/export/pdf', [OwnerReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/orders', [OwnerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OwnerOrderController::class, 'show'])->name('orders.show');
    Route::get('/services', [OwnerServiceController::class, 'index'])->name('services.index');
    Route::patch('/services/{service}', [OwnerServiceController::class, 'update'])->name('services.update');
    Route::get('/admins', [OwnerAdminController::class, 'index'])->name('admins.index');
    Route::post('/admins', [OwnerAdminController::class, 'store'])->name('admins.store');
    Route::patch('/admins/{admin}/status', [OwnerAdminController::class, 'status'])->name('admins.status');
    Route::patch('/admins/{admin}/password', [OwnerAdminController::class, 'password'])->name('admins.password');
});

<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ==========================================
// PUBLIC & LOCALIZATION ROUTES
// ==========================================
Route::get('/set-locale/{lang}', function ($lang) {
    if (in_array($lang, ['id', 'en'])) {
        session(['locale' => $lang]);
    }
    return redirect()->back();
})->name('set-locale');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ==========================================
// AUTHENTICATED PLATFORM ROUTES
// ==========================================
Route::middleware('auth')->group(function () {
    // Default entrypoint redirects to dashboard
    Route::get('/', fn() => redirect()->route('dashboard'));

    // Dashboard & Live Radar Map
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/map-feed', [DashboardController::class, 'mapFeed'])->name('dashboard.map-feed');
    Route::get('/dashboard/search', [DashboardController::class, 'search'])->name('dashboard.search');

    // Dedicated Tracking & Maps Command Center (Wajib PPT)
    Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');
    Route::get('/tracking/{id}', [TrackingController::class, 'show'])->name('tracking.show');

    // Notifications
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // Switch demo account: logs out current session and redirects to /login
    Route::post('/switch-account', [AuthController::class, 'switchAccount'])->name('auth.switch-account');

    // Shipments (Read-access for all authenticated users; Customers restricted to own shipments in controller)
    Route::get('/shipments/export', [ShipmentController::class, 'export'])->name('shipments.export');
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/{id}', [ShipmentController::class, 'show'])->name('shipments.show');

    // Exceptions & Risk Engine (Read-access: Customers scoped to own shipments)
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');

    // Account Profile Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings/profile', [SettingController::class, 'updateProfile'])->name('settings.profile');

    // ==========================================
    // OPERATOR & ADMIN PRIVILEGES (Slide 5 Wajib PPT)
    // ==========================================
    Route::middleware('role:ADMIN,OPERATOR')->group(function () {
        // Operational Hubs, Carriers, and SLA Performance Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
        Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');

        // Shipment Management & Progression
        Route::get('/shipments-create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{id}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
        Route::put('/shipments/{id}', [ShipmentController::class, 'update'])->name('shipments.update');
        Route::post('/shipments/{id}/transition', [ShipmentController::class, 'transitionStatus'])->name('shipments.transition');
        Route::post('/shipments/{id}/transition-status', [ShipmentController::class, 'transitionStatus'])->name('shipments.transition-status');
        Route::post('/shipments/{id}/tracking', [ShipmentController::class, 'addTrackingEvent'])->name('shipments.tracking.store');
        Route::post('/shipments/{id}/add-event', [ShipmentController::class, 'addTrackingEvent'])->name('shipments.add-event');
        Route::post('/shipments/{id}/live-gps', [ShipmentController::class, 'recordDriverGps'])->name('shipments.live-gps');

        // Exception Management
        Route::post('/shipments/{id}/exceptions', [ExceptionController::class, 'store'])->name('exceptions.store');
        Route::post('/shipments/{id}/exception', [ExceptionController::class, 'store'])->name('shipments.exception.store');
        Route::post('/exceptions/{id}/resolve', [ExceptionController::class, 'resolve'])->name('exceptions.resolve');
    });

    // ==========================================
    // ADMIN EXCLUSIVE PRIVILEGES (Slide 5 Wajib PPT)
    // ==========================================
    Route::middleware('role:ADMIN')->group(function () {
        // System delay & control tower threshold configuration
        Route::post('/settings/system', [SettingController::class, 'updateSystem'])->name('settings.system');

        // Master Carrier & Location Management
        Route::delete('/shipments/{id}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');
        Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::put('/carriers/{id}', [CarrierController::class, 'update'])->name('carriers.update');
        Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
        Route::put('/locations/{id}', [LocationController::class, 'update'])->name('locations.update');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');

        // User Management (Admin only)
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    // API Documentation Page
    Route::get('/api/documentation', function () {
        return view('api.docs');
    })->name('api.documentation');
});

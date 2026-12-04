<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SalesController;
use App\Http\Controllers\Api\UnitController;
use App\Http\Controllers\Api\ClusterController;
use App\Http\Controllers\Api\CustomerLeadController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\PaymentSchemeController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\FollowUpHistoryController;
use App\Http\Controllers\Api\SystemLogController;
use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\PublicInfoController;
use App\Http\Controllers\Api\PublicPostController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\GoogleAuthController;

/*
|--------------------------------------------------------------------------
| Route publik (konsumen) — tanpa autentikasi
|--------------------------------------------------------------------------
*/
Route::prefix('public')->group(function () {
    Route::get('/units', [PublicInfoController::class, 'publicUnits']);
    Route::get('/units/{id}', [PublicInfoController::class, 'publicUnitDetail']);
    Route::get('/payment-schemes', [PublicInfoController::class, 'paymentSchemes']);
    Route::get('/sales-contacts', [PublicInfoController::class, 'salesContacts']);
    Route::get('/project-locations', [PublicInfoController::class, 'projectLocations']);
    Route::get('/news-gallery', [PublicInfoController::class, 'newsAndGallery']);
    Route::get('/featured-units', [PublicInfoController::class, 'featuredUnits']);
    Route::get('/settings', [SettingController::class, 'publicSettings']);
    Route::get('/auth-config', [GoogleAuthController::class, 'config']);
});

// Pembatas laju login dikerjakan di AuthController (LoginThrottle) supaya hanya
// percobaan gagal yang dihitung, bukan setiap permintaan masuk yang berhasil.
Route::post('/login', [AuthController::class, 'login']);

// Alur lupa password untuk tamu: kirim tautan verifikasi, lalu simpan kata sandi baru
// bersama token tersebut. Kata sandi lama tidak pernah diminta pada alur ini.
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:forgot-password');
Route::post('/reset-password/token', [AuthController::class, 'resetPasswordWithToken'])->middleware('throttle:auth-password');

/*
|--------------------------------------------------------------------------
| Route internal — seluruhnya requires autentikasi Sanctum
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'force.password'])->group(function () {
    // Autentikasi & sesi — daftar sesi hanya milik Super Admin.
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:auth-password');
    Route::get('/sessions', [AuthController::class, 'sessions'])->middleware('role:super_admin');

    // Sesi berjalan: sisa waktu token dan perpanjangan lewat token baru.
    Route::get('/session/status', [AuthController::class, 'sessionStatus']);
    Route::post('/session/refresh', [AuthController::class, 'refreshSession'])->middleware('throttle:auth-password');

    // Notifikasi — setiap aktor atas namanya sendiri
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // Profil mandiri — setiap aktor atas akunnya sendiri (Wireframe 2.47)
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::match(['put', 'post'], '/profile', [ProfileController::class, 'update']);

    // Penautan akun Google atas nama sendiri (halaman Profil)
    Route::post('auth/google/link', [GoogleAuthController::class, 'linkStart']);
    Route::delete('auth/google/link', [GoogleAuthController::class, 'unlink']);

    // b. Manajemen Data Unit — Manajer hanya melihat, Super Admin yang mengubah.
    Route::middleware('role:super_admin,manager')->group(function () {
        Route::get('units/clusters', [UnitController::class, 'clusters']);
        Route::apiResource('units', UnitController::class)->only(['index', 'show']);
    });
    Route::middleware('role:super_admin')->group(function () {
        Route::apiResource('units', UnitController::class)->only(['store', 'update', 'destroy']);
    });
    Route::get('units-available', [UnitController::class, 'availableUnits']);

    // b.1 Cluster — Super Admin mengelola, Manajer hanya melihat.
    Route::middleware('role:super_admin,manager')->group(function () {
        Route::get('clusters', [ClusterController::class, 'index']);
        Route::get('clusters/{id}', [ClusterController::class, 'show']);
        Route::get('projects', [ClusterController::class, 'projects']);
    });
    Route::middleware('role:super_admin')->group(function () {
        Route::post('clusters', [ClusterController::class, 'store']);
        Route::put('clusters/{id}', [ClusterController::class, 'update']);
        Route::patch('clusters/{id}/arsipkan', [ClusterController::class, 'archive']);
        Route::delete('clusters/{id}', [ClusterController::class, 'destroy']);
    });

    // h. Manajemen Data Sales — Super Admin dan Manajer hanya dapat melihat data & kinerja sales.
    Route::middleware('role:sales,super_admin,manager')
        ->get('sales/{id}/performance', [SalesController::class, 'performance']);

    Route::middleware('role:super_admin,manager')->group(function () {
        Route::apiResource('sales', SalesController::class)->only(['index', 'show']);
    });

    Route::middleware('role:none')->group(function () {
        Route::post('sales/{id}/reset-password', [SalesController::class, 'resetPassword']);
        Route::apiResource('sales', SalesController::class)->except(['index', 'show']);
    });

    // e. Calon konsumen, follow up, pemesanan, dan pembayaran.
    // Semua aktor internal boleh membaca; Manajer tidak boleh mengelola (hanya lihat),
    // Super Admin hanya melihat pembayaran, sedangkan Sales tetap pencatat utama pembayaran.
    Route::middleware('role:sales,super_admin,manager')->group(function () {
        Route::apiResource('customer-leads', CustomerLeadController::class)->only(['index', 'show']);
        Route::apiResource('follow-ups', FollowUpHistoryController::class)->only(['index', 'show']);
        Route::apiResource('bookings', BookingController::class)->only(['index', 'show']);
        Route::apiResource('payments', PaymentController::class)->only(['index', 'show']);
    });

    Route::middleware('role:sales,super_admin')->group(function () {
        Route::apiResource('customer-leads', CustomerLeadController::class)->except(['index', 'show']);
        // Revisi 18: tombol Batal pada Data Konsumen membatalkan seluruh pemesanan lead.
        Route::post('customer-leads/{id}/batalkan', [CustomerLeadController::class, 'batalkan']);
        Route::apiResource('follow-ups', FollowUpHistoryController::class)->except(['index', 'show', 'update']);
        Route::apiResource('bookings', BookingController::class)->except(['index', 'show']);
        Route::patch('bookings/{id}/cancel', [BookingController::class, 'cancel']);
    });

    Route::middleware('role:sales')->group(function () {
        Route::apiResource('payments', PaymentController::class)->except(['index', 'show']);
    });

    Route::put('payments/{id}/verify', [PaymentController::class, 'verify'])
        ->middleware('role:none');

    // Skema pembayaran — daftar dibaca semua peran internal (form booking sales),
    // hanya super admin yang berhak mengubah.
    Route::get('payment-schemes', [PaymentSchemeController::class, 'index'])
        ->middleware('role:sales,super_admin,manager');
    Route::get('payment-schemes/{id}', [PaymentSchemeController::class, 'show'])
        ->middleware('role:super_admin,manager');
    Route::middleware('role:super_admin')
        ->apiResource('payment-schemes', PaymentSchemeController::class)->except(['index', 'show']);
    Route::post('payment-schemes/{id}/simulate', [PaymentSchemeController::class, 'simulate']);

    // Jejak audit dan log sistem — hanya Super Admin (Manajer tidak memiliki menu log).
    Route::apiResource('system-logs', SystemLogController::class)->only(['index', 'store', 'show'])
        ->middleware('role:super_admin');
    Route::get('activity-logs', [ActivityLogController::class, 'index'])->middleware('role:super_admin');

    // f. Dashboard
    Route::prefix('dashboard')->group(function () {
        Route::get('/super-admin', [DashboardController::class, 'superAdminDashboard'])
            ->middleware('role:super_admin');
        Route::get('/manager', [DashboardController::class, 'adminSalesDashboard'])
            ->middleware('role:manager,super_admin');
        Route::get('/admin-sales', [DashboardController::class, 'adminSalesDashboard'])
            ->middleware('role:manager,super_admin');
        Route::get('/sales', [DashboardController::class, 'salesDashboard'])
            ->middleware('role:sales,super_admin');
    });

    // f. Laporan — Super Admin dan Manajer melihat/ekspor laporan; simpan ringkasan hanya Super Admin.
    Route::prefix('reports')->middleware('role:super_admin,manager')->group(function () {
        Route::get('/sales', [ReportController::class, 'salesReport']);
        Route::get('/settlement', [ReportController::class, 'settlementReport']);
        Route::get('/performance', [ReportController::class, 'salesPerformanceReport']);
        Route::get('/consumers', [ReportController::class, 'consumerReport']);
        Route::get('/export', [ReportController::class, 'exportReport']);
    });
    Route::post('reports/summarize', [ReportController::class, 'summarize'])->middleware('role:super_admin');

    // Laporan milik sales yang login (Wireframe 2.46)
    Route::middleware('role:sales')->group(function () {
        Route::get('reports/my-sales', [ReportController::class, 'mySalesReport']);
        Route::get('reports/my-sales/export', [ReportController::class, 'exportMySalesReport']);
    });

    // Pengaturan sistem (Wireframe 2.34) & tampilan halaman publik
    Route::middleware('role:super_admin')->group(function () {
        Route::get('settings', [SettingController::class, 'index']);
        Route::put('settings', [SettingController::class, 'update']);
        Route::post('settings/public-image', [SettingController::class, 'updatePublicImage']);

        Route::apiResource('public-posts', PublicPostController::class)->except(['show']);
    });
});

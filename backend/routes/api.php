<?php

use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminAnalyticsController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminPromotionController;
use App\Http\Controllers\Admin\AdminReportsController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminShippingZoneController;
use App\Http\Controllers\Admin\AdminSpkSmartController;
use App\Http\Controllers\Admin\AdminStatsController;
use App\Http\Controllers\Admin\AdminUploadController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserOrderController;
use App\Http\Controllers\UserPointsController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// PUBLIC ROUTES
// =========================================================================

// Catalog & categories
Route::get('/get.product.php', [ProductController::class, 'index']);
Route::get('/get.search_suggestions.php', [ProductController::class, 'suggestions']);

// Promo aktif (block / b1g1 / bundle) untuk katalog & keranjang
Route::get('/get.promotions.php', [PromotionController::class, 'index']);

// Ulasan produk (publik baca)
Route::get('/product_reviews.php', [ReviewController::class, 'show']);

// Authentication
Route::post('/user/register.php', [AuthController::class, 'register']);
Route::post('/user/login.php', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/user/googleauth.php', [AuthController::class, 'googleAuth']);

// Lupa / reset password
Route::post('/user/forgot-password.php', [PasswordResetController::class, 'forgot'])->middleware('throttle:login');
Route::post('/user/reset-password.php', [PasswordResetController::class, 'reset'])->middleware('throttle:login');

// Informasi toko publik (dipakai struk, invoice, notifikasi WA)
Route::get('/public/settings.php', [SettingController::class, 'publicIndex']);

// Daftar zona ongkir aktif (dipakai checkout, publik)
Route::get('/shipping_zones.php', [SettingController::class, 'publicZones']);

// Webhook pembayaran Midtrans (dipanggil server Midtrans, tanpa token)
Route::post('/midtrans/webhook.php', [MidtransWebhookController::class, 'handle']);

// =========================================================================
// AUTHENTICATED ROUTES (Sanctum token)
// =========================================================================
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/user/logout.php', [AuthController::class, 'logout']);

    // Checkout / Create Order
    Route::post('/cart/create_order.php', [OrderController::class, 'create']);

    // Midtrans: buat transaksi Snap & cek status pembayaran
    Route::post('/cart/midtrans_snap.php', [OrderController::class, 'snap']);
    Route::post('/cart/midtrans_charge.php', [OrderController::class, 'charge']);
    Route::post('/cart/midtrans_check_status.php', [OrderController::class, 'checkPaymentStatus']);

    // Pesanan saya
    Route::get('/orders.php', [UserOrderController::class, 'index']);
    Route::get('/orders/detail.php', [UserOrderController::class, 'show']);

    // Nilai & ulas produk
    Route::post('/product/review.php', [ReviewController::class, 'store']);

    // Poin/koin member
    Route::get('/user/points.php', [UserPointsController::class, 'index']);

    // Perbarui profil sendiri
    Route::put('/user/update.php', [UserProfileController::class, 'update']);
});

// =========================================================================
// ADMIN/OWNER ROUTES (panel: ringkasan, transaksi, laporan)
// =========================================================================
Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    // Orders
    Route::get('/admin/orders.php', [AdminOrderController::class, 'index']);
    Route::get('/admin/orders/detail.php', [AdminOrderController::class, 'show']);
    Route::put('/admin/orders.php', [AdminOrderController::class, 'update']);

    // Stats / Dashboard
    Route::get('/admin/stats.php', [AdminStatsController::class, 'index']);

    // Reports per periode (hari/minggu/bulan/tahun) + export CSV
Route::get('/admin/reports.php', [AdminReportsController::class, 'index']);
Route::get('/admin/reports/export.php', [AdminReportsController::class, 'export']);
Route::get('/admin/analytics.php', [AdminAnalyticsController::class, 'index']);

// SPK SMART (Sistem Pendukung Keputusan Pengadaan Barang)
Route::get('/admin/spk-smart.php', [AdminSpkSmartController::class, 'index']);
Route::post('/admin/spk-smart/weights.php', [AdminSpkSmartController::class, 'updateWeights']);
Route::post('/admin/products/restock.php', [AdminProductController::class, 'restock']);
});

// =========================================================================
// MANAGER ROUTES (khusus Admin: produk, kategori, staf, pengaturan)
// =========================================================================
Route::middleware(['auth:sanctum', 'manager'])->group(function () {
    // Products CRUD
    Route::get('/admin/products.php', [AdminProductController::class, 'index']);
    Route::post('/admin/products.php', [AdminProductController::class, 'store']);
    Route::put('/admin/products.php', [AdminProductController::class, 'update']);
    Route::delete('/admin/products.php', [AdminProductController::class, 'destroy']);

    // Upload product image
    Route::post('/admin/upload_product_image.php', [AdminUploadController::class, 'store']);
    Route::post('/admin/upload_store_logo.php', [AdminUploadController::class, 'logo']);

    // Users & Staff management
    Route::get('/admin/users.php', [AdminUserController::class, 'index']);
    Route::post('/admin/users.php', [AdminUserController::class, 'store']);
    Route::put('/admin/users.php', [AdminUserController::class, 'update']);
    Route::post('/admin/users/toggle-active.php', [AdminUserController::class, 'toggleActive']);
    Route::delete('/admin/users.php', [AdminUserController::class, 'destroy']);

    // Category
    Route::get('/admin/categories.php', [AdminCategoryController::class, 'index']);
    Route::post('/admin/categories.php', [AdminCategoryController::class, 'store']);
    Route::put('/admin/categories.php/{id}', [AdminCategoryController::class, 'update']);
    Route::delete('/admin/categories.php/{id}', [AdminCategoryController::class, 'destroy']);

    // Promotions (diskon blok / B1G1 / bundle)
    Route::get('/admin/promos.php', [AdminPromotionController::class, 'index']);
    Route::post('/admin/promos.php', [AdminPromotionController::class, 'store']);
    Route::put('/admin/promos.php', [AdminPromotionController::class, 'update']);
    Route::delete('/admin/promos.php', [AdminPromotionController::class, 'destroy']);

    // Shipping zones (ongkir per zona)
    Route::get('/admin/shipping_zones.php', [AdminShippingZoneController::class, 'index']);
    Route::post('/admin/shipping_zones.php', [AdminShippingZoneController::class, 'store']);
    Route::put('/admin/shipping_zones.php', [AdminShippingZoneController::class, 'update']);
    Route::delete('/admin/shipping_zones.php', [AdminShippingZoneController::class, 'destroy']);

    // Store settings
    Route::get('/admin/settings.php', [AdminSettingController::class, 'index']);
    Route::put('/admin/settings.php', [AdminSettingController::class, 'update']);
});
// Cashier routes
use App\Http\Controllers\Cashier\CashierOrderController;
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/cashier/orders.php', [CashierOrderController::class, 'index']);
    Route::put('/cashier/orders.php', [CashierOrderController::class, 'update']);
    Route::get('/cashier/orders/count.php', [CashierOrderController::class, 'count']);
});

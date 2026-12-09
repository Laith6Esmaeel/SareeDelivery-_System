<?php

use App\Http\Controllers\Api\V1\Admin\DispatchControlController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\Captain\CaptainDutyController;
use App\Http\Controllers\Api\V1\Captain\CaptainOrderController;
use App\Http\Controllers\Api\V1\Customer\CustomerOrderController;
use App\Http\Controllers\Api\V1\Customer\StoreController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Customer\ErrandAndInvoiceController;
// تفعيل مصادقة قنوات Laravel Reverb الخاصة لتطبيقات Flutter
Broadcast::routes(['middleware' => ['auth:sanctum']]);

Route::prefix('v1')->group(function () {
    // مسارات المصادقة العامة
    Route::post('/auth/direct-enter', [AuthController::class, 'directEnter']);
    Route::post('/auth/send-otp', [AuthController::class, 'sendOtp']);
    Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);

    // داخل Route::prefix('v1')->group(...) - متاح للجميع لعرض الإعلانات:
    Route::get('/announcements', [ErrandAndInvoiceController::class, 'announcements']);


    // مسارات المصادقة العامة
    Route::post('/auth/send-otp', [AuthController::class, 'sendOtp']);
    Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);

    // تصفح المتاجر والمنتجات متاح للجميع
    Route::get('/stores', [StoreController::class, 'index']);
    Route::get('/stores/{store}/products', [StoreController::class, 'products']);

    // المسارات المحمية بـ Sanctum
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
        // مسارات تطبيق العميل (Customer App)
        Route::prefix('customer')->group(function () {
            Route::post('/promo-codes/validate', [CustomerOrderController::class, 'validatePromoCode']);
            Route::get('/addresses', [StoreController::class, 'addresses']);
            Route::post('/addresses', [StoreController::class, 'storeAddress']);
            Route::get('/orders', [CustomerOrderController::class, 'index']);
            Route::post('/orders', [CustomerOrderController::class, 'store']);
            Route::get('/orders/{order}/track', [CustomerOrderController::class, 'track']);
            Route::post('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel']);
            // داخل Route::prefix('customer')->group(...) المحمي بـ Sanctum:
            Route::post('/errands', [ErrandAndInvoiceController::class, 'storeErrand']);
            Route::post('/orders/{order}/invoices/{invoice}/dispute', [ErrandAndInvoiceController::class, 'disputeInvoice']);
        });

        // مسارات تطبيق الدليفري / الكابتن (Captain App)
        Route::prefix('captain')->group(function () {
                Route::post('/orders/{order}/invoices', [CaptainOrderController::class, 'submitInvoice']);

    // داخل Route::prefix('captain')->group(...) المحمي بـ Sanctum:
    Route::post('/orders/{order}/errand-arrived', [CaptainOrderController::class, 'arriveAtErrandPickup']);
    Route::post('/orders/{order}/errand-picked-up', [CaptainOrderController::class, 'completeErrandPickup']);
            Route::post('/duty/toggle', [CaptainDutyController::class, 'toggleDuty']);
            Route::post('/location', [CaptainDutyController::class, 'updateLocation']);
            Route::get('/custody/summary', [CaptainDutyController::class, 'custodySummary']);

            Route::get('/orders/active', [CaptainOrderController::class, 'activeOrder']);
            Route::post('/assignments/{assignment}/accept', [CaptainOrderController::class, 'acceptOffer']);
            Route::post('/assignments/{assignment}/reject', [CaptainOrderController::class, 'rejectOffer']);
            Route::post('/sub-orders/{subOrder}/arrived', [CaptainOrderController::class, 'arriveAtStore']);
            Route::post('/sub-orders/{subOrder}/picked-up', [CaptainOrderController::class, 'pickupFromStore']);
            Route::post('/orders/{order}/deliver', [CaptainOrderController::class, 'deliverOrder']);
        });

        // مسارات غرفة العمليات والإدارة (Operations & Finance)
        Route::prefix('admin')->group(function () {
            Route::get('/dispatch/live-state', [DispatchControlController::class, 'liveState']);
            Route::post('/dispatch/mode', [DispatchControlController::class, 'updateMode']);
            Route::post('/orders/{order}/assign-manual', [DispatchControlController::class, 'assignManual']);
            Route::post('/captains/{captain}/settle-cash', [DispatchControlController::class, 'settleCash']);
        });
    });
});

<?php

use App\Http\Controllers as Web;
use App\Library\BankCard;
use App\Library\CashPayment;
use App\Library\Fawry;
use App\Library\InstaPay;
use App\Library\OrangeCash;
use App\Library\VodafoneCash;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// Legacy dashboard alias — the SPA and older links still point at /dashboard.
Route::get('/dashboard', fn () => redirect()->route('admin.dashboard.index'))
    ->middleware('auth')
    ->name('dashboard.redirect');

// Public landing page — the marketing site that used to be a separate Vite
// build on Vercel. Rendered from Blade so the copy is in the server response.
// It is named `home` because the auth and admin layouts already link to
// route('home') ("View Website" / "Back to Home") and nothing defined it.
// SecurityHeaders gives this route the strict vercel.json policy.
Route::view('/', 'web.landing')->name('home');

// Manual Payment Routes (kept for supplier payments)
// Require authentication + rate limit to prevent unauthenticated gateway-transaction spam (F-06).
Route::get('/payments-gateways/{plan_id}/{business_id}', [Web\PaymentController::class, 'index'])->middleware(['auth', 'throttle:20,1'])->name('payments-gateways.index');
Route::post('/payments/{plan_id}/{gateway_id}', [Web\PaymentController::class, 'payment'])->middleware(['auth', 'throttle:20,1'])->name('payments-gateways.payment');
Route::get('/order-status', [Web\PaymentController::class, 'orderStatus'])->name('order.status');

// Egyptian Payment Gateway Routes
Route::middleware('throttle:30,1')->group(function () {
    Route::controller(VodafoneCash::class)->group(function () {
        Route::get('/vodafone-cash', 'view')->name('vodafone-cash.view');
        Route::post('/vodafone-cash/status', 'status')->name('vodafone-cash.status');
    });

    Route::controller(OrangeCash::class)->group(function () {
        Route::get('/orange-cash', 'view')->name('orange-cash.view');
        Route::post('/orange-cash/status', 'status')->name('orange-cash.status');
    });

    Route::controller(InstaPay::class)->group(function () {
        Route::get('/instapay', 'view')->name('instapay.view');
        Route::post('/instapay/status', 'status')->name('instapay.status');
    });

    Route::controller(BankCard::class)->group(function () {
        Route::get('/bank-card', 'view')->name('bank-card.view');
        Route::post('/bank-card/status', 'status')->name('bank-card.status');
    });

    Route::controller(Fawry::class)->group(function () {
        Route::get('/fawry', 'view')->name('fawry.view');
        Route::post('/fawry/status', 'status')->name('fawry.status');
    });

    Route::controller(CashPayment::class)->group(function () {
        Route::get('/cash-payment', 'view')->name('cash-payment.view');
        Route::post('/cash-payment/status', 'status')->name('cash-payment.status');
    });
});

// Payment success/failed routes
Route::get('/payment/success', [Web\PaymentController::class, 'success'])->name('payment.success')->middleware(['auth', 'throttle:30,1']);
Route::get('/payment/failed', [Web\PaymentController::class, 'failed'])->name('payment.failed')->middleware('throttle:30,1');

require __DIR__.'/auth.php';

// ═══ Paid signup: the door in front of every new account ═══
// Reached with a verified Google identity but no account. It records a
// SubscriptionRequest; nothing is provisioned until an admin approves it.
Route::middleware('guest')->group(function () {
    Route::get('/subscribe', [\App\Http\Controllers\Web\SubscribeController::class, 'show'])->name('subscribe.show');
    Route::post('/subscribe', [\App\Http\Controllers\Web\SubscribeController::class, 'store'])
        ->middleware('throttle:auth-guest')
        ->name('subscribe.store');
});

// ═══ Storefront (per-tenant public shop) + payment gateway callbacks ═══
Route::prefix('store/{slug}')->name('store.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Web\StorefrontController::class, 'show'])->name('show');
    // Public and unauthenticated: it writes a store_orders row per call, so it
    // needs a per-IP budget or it is a free way to fill the table.
    Route::post('/checkout', [\App\Http\Controllers\Web\StorefrontController::class, 'checkout'])
        ->middleware('throttle:20,1')
        ->name('checkout');
});
// {gateway} is constrained at the route level so an unknown name never reaches
// the controller, and {transaction} must be numeric so the int type hint cannot
// be used to probe. 60/min leaves room for a gateway's own retry burst.
Route::get('/gateway/{gateway}/callback/{transaction}', \App\Http\Controllers\Web\GatewayWebhookController::class)
    ->where(['gateway' => 'fawry|instapay', 'transaction' => '[0-9]+'])
    ->middleware('throttle:60,1')
    ->name('web.gateway.callback');

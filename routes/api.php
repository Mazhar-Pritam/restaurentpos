<?php

use App\Http\Controllers\Store\AddressController;
use App\Http\Controllers\Store\AuthController;
use App\Http\Controllers\Store\CouponController;
use App\Http\Controllers\Store\MenuController;
use App\Http\Controllers\Store\OrderController;
use App\Http\Controllers\Store\PasswordResetController;
use App\Http\Controllers\Store\PaymentController;
use App\Http\Controllers\Store\ReservationController;
use App\Http\Middleware\AuthenticateWebAccount;
use Illuminate\Support\Facades\Route;

// ওয়েবসাইটের API। Laravel নিজে /api যোগ করে, তাই পুরো পথ: /api/store/...
Route::prefix('store')->name('store.')->group(function () {
    Route::get('info', [MenuController::class, 'info'])->name('info');
    Route::get('menu', [MenuController::class, 'index'])->name('menu');

    Route::get('reservations/availability', [ReservationController::class, 'availability'])->name('reservations.availability');

    // SSLCommerz callback (গেটওয়ে থেকে আসে, তাই লগইন-টোকেন ছাড়া; ভেতরে লেনদেন নিজে যাচাই হয়)
    Route::match(['get', 'post'], 'payment/success', [PaymentController::class, 'success'])->name('payment.success');
    Route::match(['get', 'post'], 'payment/fail', [PaymentController::class, 'fail'])->name('payment.fail');
    Route::match(['get', 'post'], 'payment/cancel', [PaymentController::class, 'cancel'])->name('payment.cancel');
    Route::post('payment/ipn', [PaymentController::class, 'ipn'])->name('payment.ipn');

    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register');
    Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1')->name('password.forgot');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.reset');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');

    Route::middleware(AuthenticateWebAccount::class)->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::put('me', [AuthController::class, 'update'])->name('me.update');
        Route::put('me/password', [AuthController::class, 'password'])->middleware('throttle:10,1')->name('me.password');

        Route::post('coupons/validate', [CouponController::class, 'validateCode'])->middleware('throttle:30,1')->name('coupons.validate');

        Route::get('addresses', [AddressController::class, 'index'])->name('addresses.index');
        Route::post('addresses', [AddressController::class, 'store'])->name('addresses.store');
        Route::put('addresses/{id}', [AddressController::class, 'update'])->whereNumber('id')->name('addresses.update');
        Route::delete('addresses/{id}', [AddressController::class, 'destroy'])->whereNumber('id')->name('addresses.destroy');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:20,1')->name('orders.store');
        Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::post('reservations', [ReservationController::class, 'store'])->middleware('throttle:10,1')->name('reservations.store');
        Route::patch('reservations/{id}/cancel', [ReservationController::class, 'cancel'])->whereNumber('id')->name('reservations.cancel');

        Route::get('payments/{tranId}', [PaymentController::class, 'show'])->where('tranId', '[A-Za-z0-9]+')->name('payments.show');
        Route::get('orders/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('orders.show');
    });
});

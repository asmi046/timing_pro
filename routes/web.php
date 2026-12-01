<?php

use App\Http\Controllers\LeadController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\YooKassaWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
})->name('home');

Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');

Route::post('/yookassa/webhook', [YooKassaWebhookController::class, 'handle'])->name('yookassa.webhook');

Route::controller(PaymentController::class)->group(function () {
    Route::get('/payment/success', 'success')->name('payment.success');
    Route::get('/payment/fail', 'fail')->name('payment.fail');
});

Route::controller(PageController::class)->group(function () {
    Route::get('/contacts', 'contacts')->name('pages.contacts');
    Route::get('/privacy', 'privacy')->name('pages.privacy');
    Route::get('/consent', 'consent')->name('pages.consent');
    Route::get('/payment-delivery', 'payment')->name('pages.payment');
});

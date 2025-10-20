<?php

use App\Http\Controllers\MarketingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('marketing')->name('marketing.')->group(function () {
    
    // Customer email routes
    Route::get('/customer-emails', [MarketingController::class, 'customerEmails'])->name('customer-emails');
    Route::post('/customer-emails/send', [MarketingController::class, 'sendCustomerEmail'])->name('customer-emails.send');
    Route::post('/customer-emails/payment-reminder', [MarketingController::class, 'sendPaymentReminder'])->name('customer-emails.payment-reminder');
    Route::post('/customer-emails/payment-confirmation', [MarketingController::class, 'sendPaymentConfirmation'])->name('customer-emails.payment-confirmation');
    
});
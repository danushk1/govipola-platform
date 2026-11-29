<?php

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use Modules\Advertising\Http\Controllers\AdBillingController;
use Modules\Advertising\Http\Controllers\AdServingController;
use Modules\Advertising\Http\Controllers\AdvertiserAuthController;
use Modules\Advertising\Http\Controllers\AdvertiserPortalController;
use Modules\Advertising\Http\Middleware\AuthenticateAdvertiser;

Route::middleware(['web'])->group(function () {
    // Public ad serving & click tracking endpoints
    Route::post('/ads/impression', [AdServingController::class, 'impression'])
        ->middleware('throttle:ads-click')
        ->name('ads.impression');

    Route::get('/ads/go/{campaign}', [AdServingController::class, 'clickRedirect'])
        ->middleware(['signed', 'throttle:ads-click'])
        ->name('ads.go');

    // PayHere IPN Webhook (signature-verified, CSRF-exempt)
    Route::post('/ads/payments/payhere/notify', [AdBillingController::class, 'payhereWebhook'])
        ->withoutMiddleware([VerifyCsrfToken::class, ValidateCsrfToken::class])
        ->name('ads.payments.payhere.notify');

    // Advertiser Portal Authentication & Locale Switching
    Route::prefix('advertise')->name('ads.')->group(function () {
        Route::get('/locale/{locale}', [AdvertiserAuthController::class, 'switchLocale'])->name('locale');
        Route::get('/auth', [AdvertiserAuthController::class, 'showAuth'])->name('auth');
        Route::post('/auth/send-otp', [AdvertiserAuthController::class, 'sendOtp'])
            ->middleware('throttle:ads-login')
            ->name('auth.send-otp');
        Route::post('/auth/verify-otp', [AdvertiserAuthController::class, 'verifyOtp'])
            ->middleware('throttle:ads-login')
            ->name('auth.verify-otp');
        Route::post('/auth/attach-account', [AdvertiserAuthController::class, 'registerFromWebUser'])
            ->middleware('auth')
            ->name('auth.attach');
        Route::post('/logout', [AdvertiserAuthController::class, 'logout'])->name('logout');

        // Authenticated Advertiser Workspace
        Route::middleware([AuthenticateAdvertiser::class])->group(function () {
            Route::get('/', [AdvertiserPortalController::class, 'dashboard'])->name('dashboard');
            Route::post('/profile', [AdvertiserAuthController::class, 'updateProfile'])->name('profile.update');

            Route::get('/campaigns/create', [AdvertiserPortalController::class, 'create'])->name('campaigns.create');
            Route::post('/campaigns/quote', [AdvertiserPortalController::class, 'quote'])->name('campaigns.quote');
            Route::post('/campaigns', [AdvertiserPortalController::class, 'store'])
                ->middleware('throttle:ads-campaign')
                ->name('campaigns.store');

            Route::post('/campaigns/{campaign}/resubmit', [AdvertiserPortalController::class, 'resubmit'])
                ->middleware('throttle:ads-campaign')
                ->name('campaigns.resubmit');
            Route::post('/campaigns/{campaign}/pause', [AdvertiserPortalController::class, 'pause'])->name('campaigns.pause');
            Route::post('/campaigns/{campaign}/resume', [AdvertiserPortalController::class, 'resume'])->name('campaigns.resume');
            Route::post('/campaigns/{campaign}/extend', [AdvertiserPortalController::class, 'extend'])->name('campaigns.extend');
            Route::get('/campaigns/{campaign}/report', [AdvertiserPortalController::class, 'report'])->name('campaigns.report');
            Route::get('/campaigns/{campaign}/report.csv', [AdvertiserPortalController::class, 'reportCsv'])->name('campaigns.report.csv');

            // Billing & Invoices
            Route::get('/invoices/{invoice}', [AdBillingController::class, 'showInvoice'])->name('invoices.show');
            Route::get('/invoices/{invoice}/pdf', [AdBillingController::class, 'downloadPdf'])->name('invoices.pdf');
            Route::post('/invoices/{invoice}/bank-slip', [AdBillingController::class, 'uploadBankSlip'])
                ->middleware('throttle:ads-slip')
                ->name('invoices.bank-slip');
            Route::post('/invoices/{invoice}/payhere', [AdBillingController::class, 'initiatePayHere'])
                ->name('invoices.payhere');
        });
    });

    Route::get('/ads/payments/payhere/return', [AdBillingController::class, 'payhereReturn'])
        ->name('ads.payments.payhere.return');
});

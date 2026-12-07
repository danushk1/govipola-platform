<?php

use App\Http\Controllers\AdController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CropController;
use App\Http\Controllers\FarmerToolsController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingPromotionController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MarketPriceController;
use App\Http\Controllers\PointsController;
use App\Http\Controllers\QaSwitcherController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\SavedAlertController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WantedController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Marketplace & Legal Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [MarketplaceController::class, 'index'])->name('marketplace.index');
Route::get('/listings/{listing}', [MarketplaceController::class, 'show'])->name('listings.show');
Route::get('/shop/{shopSlug}', [MarketplaceController::class, 'shop'])->name('shop.show');
Route::get('/market-prices', [MarketPriceController::class, 'index'])->name('market-prices.index');
Route::get('/api/market-prices/guidance', [MarketPriceController::class, 'guidance'])->name('market-prices.guidance');

// Multi-language switcher
Route::get('/lang/{locale}', [AuthController::class, 'switchLanguage'])->name('lang.switch');

// Feature Pack v2.1 & v3: SEO Crop landing pages & Public Wanted Board
Route::get('/crop/{crop_slug}', [CropController::class, 'show'])->name('crop.show');
Route::get('/wanted', [WantedController::class, 'index'])->name('wanted.index');
Route::get('/go/{ad}', [AdController::class, 'click'])->name('ads.click');

// SEO Assets (Section 12.3)
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('seo.robots');

// Local QA Role Switcher (Section 12.13)
Route::get('/qa/switch/{role}', [QaSwitcherController::class, 'switchTo'])->name('qa.switch');

// Legal & Info Pages (PDPA No. 9 of 2022 compliant)
Route::get('/terms', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/points-policy', [LegalController::class, 'pointsPolicy'])->name('legal.points');
Route::view('/points-packages', 'legal.points-packages')->name('legal.points-packages');
Route::view('/refund-policy', 'legal.refund-policy')->name('legal.refund');
Route::get('/about', [LegalController::class, 'about'])->name('legal.about');
Route::get('/contact', [LegalController::class, 'contact'])->name('legal.contact');
Route::get('/help', [LegalController::class, 'help'])->name('legal.help');

// Progressive Web App (PWA) Manifest & Service Worker
Route::get('/manifest.json', fn () => response(file_get_contents(public_path('manifest.webmanifest')), 200, [
    'Content-Type' => 'application/manifest+json; charset=utf-8',
    'Cache-Control' => 'public, max-age=3600',
]));
Route::get('/manifest.webmanifest', fn () => response(file_get_contents(public_path('manifest.webmanifest')), 200, [
    'Content-Type' => 'application/manifest+json; charset=utf-8',
    'Cache-Control' => 'public, max-age=3600',
]));
Route::get('/manifest.json', fn () => response(file_get_contents(public_path('manifest.json')), 200, ['Content-Type' => 'application/manifest+json']));
Route::get('/sw.js', fn () => response(file_get_contents(public_path('sw.js')), 200, ['Content-Type' => 'application/javascript']));
Route::get('/offline.html', fn () => response(file_get_contents(public_path('offline.html')), 200, ['Content-Type' => 'text/html']));

/*
|--------------------------------------------------------------------------
| Authentication & Verification (Guest & Registered)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:guest-creation')
        ->name('register.submit');
});

// OTP dispatch & pre-submit verification endpoints
Route::post('/otp/send', [AuthController::class, 'sendOtp'])
    ->middleware('throttle:otp-send')
    ->name('otp.send');
Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])
    ->middleware('throttle:otp-send')
    ->name('otp.verify');

// Public bid placement (Registered + Guest bidding with OTP step)
Route::post('/listings/{listing}/bids', [BidController::class, 'store'])
    ->middleware('throttle:bidding')
    ->name('bids.store');

/*
|--------------------------------------------------------------------------
| Payment Gateway Webhooks & Redirects (CSRF-exempt Server-to-Server)
|--------------------------------------------------------------------------
*/
Route::post('/payments/payhere/notify', [PointsController::class, 'payhereNotify'])->name('payhere.notify');
Route::get('/payments/payhere/return', [PointsController::class, 'payhereReturn'])->name('payhere.return');
Route::get('/payments/payhere/cancel', [PointsController::class, 'payhereCancel'])->name('payhere.cancel');

/*
|--------------------------------------------------------------------------
| Authenticated User Routes (Guarded with not.banned)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'not.banned'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/notifications', [AuthController::class, 'notifications'])->name('notifications.index');

    // Points Economy (Section 3.4)
    Route::get('/points', [PointsController::class, 'index'])->name('points.index');
    Route::get('/credits', fn () => redirect()->route('points.index'))->name('credits.index');
    Route::post('/points/checkout', [PointsController::class, 'checkout'])
        ->middleware('throttle:purchases')
        ->name('points.checkout');
    Route::post('/points/upload-slip', [PointsController::class, 'uploadSlip'])
        ->middleware('throttle:purchases')
        ->name('points.upload-slip');
    Route::post('/points/extra-slot', [PointsController::class, 'purchaseExtraSlot'])
        ->name('points.extra-slot');

    // Farmer Operations
    Route::get('/farmer/dashboard', [ListingController::class, 'dashboard'])->name('farmer.dashboard');
    Route::get('/farmer/listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/farmer/listings', [ListingController::class, 'store'])->name('listings.store');
    Route::post('/farmer/listings/{listing}/close', [ListingController::class, 'close'])->name('listings.close');
    Route::post('/farmer/listings/{listing}/bump', [ListingController::class, 'bump'])
        ->middleware('throttle:bump')
        ->name('listings.bump');
    Route::post('/farmer/listings/{listing}/boost', [ListingPromotionController::class, 'boost'])->name('listings.boost');
    Route::post('/farmer/listings/{listing}/feature', [ListingPromotionController::class, 'feature'])->name('listings.feature');
    Route::post('/farmer/listings/{listing}/urgent', [ListingPromotionController::class, 'urgent'])->name('listings.urgent');

    // Bidding Lifecycle: User My Bids overview, Farmer accept & report buyer
    Route::get('/my-bids', [BidController::class, 'myBids'])->name('bids.my');
    Route::post('/listings/{listing}/bids/{bid}/accept', [BidController::class, 'accept'])->name('bids.accept');
    Route::post('/listings/{listing}/bids/{bid}/report', [BidController::class, 'report'])->name('bids.report');
    Route::post('/bids/{bid}/report', fn (\Illuminate\Http\Request $request, \App\Models\Bid $bid) => app(\App\Http\Controllers\BidController::class)->report($request, $bid->listing, $bid));

    // Phase 7: Ratings & Reviews Lifecycle
    Route::post('/bids/{bid}/rate', [RatingController::class, 'store'])->name('ratings.store');

    // Phase 7: Saved Alerts Subscriptions
    Route::get('/alerts', [SavedAlertController::class, 'index'])->name('alerts.index');
    Route::post('/alerts', [SavedAlertController::class, 'store'])->name('alerts.store');
    Route::delete('/alerts/{alert}', [SavedAlertController::class, 'destroy'])->name('alerts.destroy');

    // Finance Role Queue
    Route::get('/finance/bank-slips', [FinanceController::class, 'bankSlips'])->name('finance.bank-slips');
    Route::post('/finance/bank-slips/{id}/approve', [FinanceController::class, 'approveSlip'])->name('finance.bank-slips.approve');
    Route::post('/finance/bank-slips/{id}/reject', [FinanceController::class, 'rejectSlip'])->name('finance.bank-slips.reject');
    Route::post('/finance/points/adjust', [FinanceController::class, 'adjustPoints'])->name('finance.points.adjust');

    // Listing Q&A Comments (Section 12.5)
    Route::post('/listings/{listing}/comments', [CommentController::class, 'store'])->name('comments.store');

    // Wanted Board Operations (Section 12.8)
    Route::get('/wanted/create', [WantedController::class, 'create'])->name('wanted.create');
    Route::post('/wanted', [WantedController::class, 'store'])->name('wanted.store');
    Route::post('/wanted/{wantedRequest}/offers', [WantedController::class, 'submitOffer'])->name('wanted.offers.store');
    Route::post('/wanted/{wantedRequest}/offers/{wantedOffer}/accept', [WantedController::class, 'acceptOffer'])->name('wanted.offers.accept');

    // Farmer Offline Tools & Sales Notebook (Section 12.7)
    Route::get('/farmer/gate-qr', [FarmerToolsController::class, 'gateQr'])->name('farmer.gate-qr');
    Route::get('/farmer/sales-notebook', [FarmerToolsController::class, 'salesNotebook'])->name('farmer.sales-notebook');
    Route::get('/farmer/sales-notebook/export', [FarmerToolsController::class, 'exportSalesCsv'])->name('farmer.sales-notebook.export');
});

// Public Wanted Request Details (must be after /wanted/create)
Route::get('/wanted/{wantedRequest}', [WantedController::class, 'show'])->name('wanted.show');

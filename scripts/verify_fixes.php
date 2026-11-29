<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Listing;
use App\Models\User;
use App\Http\Middleware\SetLocale;

echo "====================================================\n";
echo "       Govipola Verification Script v2\n";
echo "====================================================\n\n";

$results = [];

// 1. Default Locale
$defaultLocale = config('app.locale');
$setLocaleDefault = SetLocale::DEFAULT_LOCALE;
$results['Default Locale is English (en)'] = ($defaultLocale === 'en' && $setLocaleDefault === 'en') ? 'PASS (en)' : "FAIL (app: $defaultLocale, mw: $setLocaleDefault)";

// 2. Test Live HTTP request to http://127.0.0.1:5000/
$ch = curl_init('http://127.0.0.1:5000/');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headers = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);
curl_close($ch);

$results['Live Server Response'] = ($httpCode === 200) ? 'PASS (200 OK)' : "FAIL ($httpCode)";

// 3. CSP Headers check
$hasUnsafeEval = str_contains($headers, "'unsafe-eval'");
$hasUnsafeInline = str_contains($headers, "'unsafe-inline'");
$results['CSP allows Alpine.js (unsafe-eval)'] = $hasUnsafeEval ? 'PASS (No eval error)' : 'FAIL';
$results['CSP allows styles (unsafe-inline)'] = $hasUnsafeInline ? 'PASS' : 'FAIL';

// 4. Default English Hero Text & Dropdown
$hasEnglishHero = str_contains($body, 'Govipola <span class="text-gold-400">Harvest</span> Marketplace');
$hasEnDropdown = str_contains($body, 'English (EN)');
$results['Default English Hero Text'] = $hasEnglishHero ? 'PASS ("Govipola Harvest Marketplace")' : 'FAIL';
$results['Language Dropdown has English (EN)'] = $hasEnDropdown ? 'PASS' : 'FAIL';

// 5. Dark Mode Toggle
$hasToggleFn = str_contains($body, 'window.toggleSiteTheme');
$hasCssIcons = str_contains($body, 'dark:hidden') && str_contains($body, 'hidden dark:block');
$results['Dark Mode Instant Toggle Function'] = $hasToggleFn ? 'PASS (window.toggleSiteTheme)' : 'FAIL';
$results['Dark Mode CSS-driven Sun/Moon Icons'] = $hasCssIcons ? 'PASS' : 'FAIL';

// 6. Card Visuals
$hasCropImages = str_contains($body, 'images/crops/');
$results['Harvest Cards display Crop Visuals'] = $hasCropImages ? 'PASS' : 'FAIL';

// Output summary
foreach ($results as $check => $status) {
    echo sprintf("[ %-50s ] %s\n", $check, $status);
}
echo "\n====================================================\n";

<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\FrontendController;
use Illuminate\Support\Facades\Route;

// Public Frontend Routes
Route::get('/', [FrontendController::class, 'index'])->name('home');
Route::post('/lookup', [FrontendController::class, 'lookup'])->name('lookup');
Route::get('/lookup', function () {
    return redirect()->route('home');
});
Route::get('/app/{package}', [FrontendController::class, 'showApp'])
    ->where('package', '[A-Za-z0-9._-]+')
    ->name('app.show');

Route::post('/app/{package}/prepare', [FrontendController::class, 'startProcessing'])
    ->where('package', '[A-Za-z0-9._-]+')
    ->name('download.prepare');

Route::get('/processing/{token}', [FrontendController::class, 'processing'])
    ->name('download.processing');
Route::get('/api/token/{token}/status', [FrontendController::class, 'tokenStatus'])
    ->name('download.status');
Route::match(['get', 'post'], '/download/{token}', [FrontendController::class, 'download'])
    ->name('download.execute');

Route::get('/api/suggest', [FrontendController::class, 'suggest'])
    ->name('api.suggest');
Route::get('/app/{package}/qr', [FrontendController::class, 'qrCode'])
    ->where('package', '[A-Za-z0-9._-]+')
    ->name('app.qr');
Route::post('/app/{package}/report', [FrontendController::class, 'submitReport'])
    ->where('package', '[A-Za-z0-9._-]+')
    ->name('app.report');

// Dedicated Bundle / Split APK Installer Page
Route::get('/apk-installer', [FrontendController::class, 'installer'])->name('installer.show');
Route::get('/apk-installer/download', [FrontendController::class, 'downloadInstaller'])->name('installer.download');

// Legal & CMS Pages
Route::get('/page/{slug}', [FrontendController::class, 'page'])->name('page.show');

// Dynamic SEO Files
Route::get('/sitemap.xml', [FrontendController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [FrontendController::class, 'robots'])->name('robots');

// Admin Authentication
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    // Protected Admin Panel Routes
    Route::middleware('admin')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

        // A-Z Settings Tabs
        Route::post('/settings/downloader/test-own-engine', [AdminController::class, 'testOwnEngine'])->name('engine.test');
        Route::post('/settings/downloader/accounts', [AdminController::class, 'saveAccountPool'])->name('engine.accounts.save');
        Route::post('/settings/downloader/test-account', [AdminController::class, 'testSingleAccount'])->name('engine.account.test');
        Route::get('/settings/{group?}', [AdminController::class, 'settings'])->name('settings');
        Route::post('/settings/{group}', [AdminController::class, 'updateSettings'])->name('settings.update');

        // Dedicated APK Installer Manager (Upload own .apk OR set direct link)
        Route::get('/installer', [AdminController::class, 'installer'])->name('installer');
        Route::post('/installer', [AdminController::class, 'updateInstaller'])->name('installer.update');
        Route::delete('/installer/file', [AdminController::class, 'deleteInstallerFile'])->name('installer.delete_file');

        // Ads Manager
        Route::get('/ads', [AdminController::class, 'ads'])->name('ads');
        Route::post('/ads/global', [AdminController::class, 'toggleGlobalAds'])->name('ads.global');
        Route::put('/ads/{adSlot}', [AdminController::class, 'updateAd'])->name('ads.update');

        // Apps / Recent Searches / Overrides
        Route::get('/apps', [AdminController::class, 'apps'])->name('apps');
        Route::post('/apps', [AdminController::class, 'storeApp'])->name('apps.store');
        Route::put('/apps/{app:id}', [AdminController::class, 'updateApp'])->name('apps.update');
        Route::post('/apps/{app:id}/refresh', [AdminController::class, 'refreshApp'])->name('apps.refresh');
        Route::delete('/apps/{app:id}', [AdminController::class, 'deleteApp'])->name('apps.delete');
        Route::get('/export/apps', [AdminController::class, 'exportAppsCsv'])->name('export.apps');

        // Reports Inbox
        Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
        Route::put('/reports/{report}', [AdminController::class, 'updateReport'])->name('reports.update');
        Route::delete('/reports/{report}', [AdminController::class, 'deleteReport'])->name('reports.delete');

        // FAQs
        Route::get('/faqs', [AdminController::class, 'faqs'])->name('faqs');
        Route::post('/faqs', [AdminController::class, 'storeFaq'])->name('faqs.store');
        Route::put('/faqs/{faq}', [AdminController::class, 'updateFaq'])->name('faqs.update');
        Route::delete('/faqs/{faq}', [AdminController::class, 'deleteFaq'])->name('faqs.delete');

        // Pages
        Route::get('/pages', [AdminController::class, 'pages'])->name('pages');
        Route::post('/pages', [AdminController::class, 'storePage'])->name('pages.store');
        Route::put('/pages/{page}', [AdminController::class, 'updatePage'])->name('pages.update');
        Route::delete('/pages/{page}', [AdminController::class, 'deletePage'])->name('pages.delete');

        // Logs & Utilities
        Route::get('/logs', [AdminController::class, 'logs'])->name('logs');
        Route::get('/export/logs', [AdminController::class, 'exportLogsCsv'])->name('export.logs');
        Route::post('/cache/clear', [AdminController::class, 'clearCache'])->name('cache.clear');
        Route::post('/sitemap/refresh', [AdminController::class, 'regenerateSitemap'])->name('sitemap.refresh');

        // Admin Profile
        Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
        Route::post('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');
    });
});

<?php

namespace App\Providers;

use App\Models\AdSlot;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function ($view) {
            try {
                if (Schema::hasTable('settings')) {
                    $siteSettings = Setting::allCached();
                } else {
                    $siteSettings = [];
                }

                if (Schema::hasTable('ad_slots')) {
                    $activeAdSlots = AdSlot::allActiveMap();
                } else {
                    $activeAdSlots = [];
                }

                if (Schema::hasTable('pages')) {
                    $footerPages = Page::where('is_active', true)
                        ->where('show_in_footer', true)
                        ->orderBy('sort_order')
                        ->get();
                } else {
                    $footerPages = collect();
                }

                $openReportsCount = Schema::hasTable('app_reports')
                    ? \App\Models\AppReport::where('status', 'open')->count()
                    : 0;
            } catch (\Throwable) {
                $siteSettings = [];
                $activeAdSlots = [];
                $footerPages = collect();
                $openReportsCount = 0;
            }

            $view->with([
                'siteSettings' => $siteSettings,
                'activeAdSlots' => $activeAdSlots,
                'footerPages' => $footerPages,
                'openReportsCount' => $openReportsCount,
            ]);
        });
    }
}

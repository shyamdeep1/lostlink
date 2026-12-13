<?php

namespace App\Providers;

use App\Enums\ItemStatus;
use App\Enums\ReportStatus;
use App\Models\Item;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        View::composer('components.notification-dropdown', function ($view): void {
            $user = Auth::user();

            $view->with('notifications', $user ? $user->notifications()->latest()->limit(5)->get() : collect());
            $view->with('unreadCount', $user ? $user->unreadNotifications()->count() : 0);
        });

        View::composer('admin.*', function ($view): void {
            $attentionCount = Item::where('status', ItemStatus::Pending->value)->count()
                + Item::where('status', ItemStatus::Active->value)
                    ->whereHas('reports', fn ($r) => $r->where('status', ReportStatus::Open->value))
                    ->count();

            $view->with('attentionCount', $attentionCount);
        });
    }
}

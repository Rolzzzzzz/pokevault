<?php

namespace App\Providers;

use App\Models\Offer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Short names for the view helpers, e.g. Format::money($value) in Blade
        $loader = AliasLoader::getInstance();
        $loader->alias('Format', \App\Support\Format::class);
        $loader->alias('Grading', \App\Support\Grading::class);
        $loader->alias('Catalog', \App\Support\Catalog::class);
    }

    public function boot(): void
    {
        // laravel/ui + Bootstrap 5 pagination markup
        Paginator::useBootstrapFive();

        // Catch N+1 queries while developing
        Model::preventLazyLoading($this->app->environment('local', 'testing'));

        // Data shared by the app shell (sidebar, top bar, mobile bars). Built once per request.
        View::composer(['partials.sidebar', 'partials.tabbar', 'partials.mobile-bar', 'partials.topbar', 'partials.bell'], function ($view) {
            $view->with(once(fn () => $this->shellData()));
        });
    }

    protected function shellData(): array
    {
        $user = auth()->user();
        if (! $user) {
            return ['sideSets' => collect(), 'sideCounts' => ['offers' => 0, 'wishlist' => 0, 'unread' => 0], 'bellItems' => collect()];
        }

        return [
            'sideSets' => DB::table('vault_items')
                ->join('cards', 'cards.id', '=', 'vault_items.card_id')
                ->join('card_sets', 'card_sets.id', '=', 'cards.card_set_id')
                ->where('vault_items.user_id', $user->id)->whereNull('vault_items.deleted_at')
                ->groupBy('card_sets.id', 'card_sets.name', 'card_sets.slug', 'card_sets.symbol')
                ->orderByDesc('count')->orderBy('card_sets.name')
                ->get(['card_sets.name', 'card_sets.slug', 'card_sets.symbol', DB::raw('COUNT(*) as count')]),
            'sideCounts' => [
                'offers' => Offer::open()->whereHas('listing', fn ($q) => $q->where('seller_id', $user->id)->where('status', 'active'))->count(),
                'wishlist' => $user->wishlistItems()->count(),
                'unread' => $user->unreadNotifications()->count(),
            ],
            'bellItems' => $user->notifications()->take(5)->get(),
        ];
    }
}

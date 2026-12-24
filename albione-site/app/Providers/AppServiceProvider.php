<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAdmin;
use App\Models\Activity;
use App\Models\ArmorItem;
use App\Models\ArmorSkill;
use App\Models\Branch;
use App\Models\Mob;
use App\Models\Skill;
use App\Models\SkillMedia;
use App\Models\Weapon;
use App\Models\WeaponLine;
use App\Models\WeaponSkill;
use App\Support\CatalogCache;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $login = strtolower((string) $request->input('login'));

            return [
                Limit::perMinutes(15, 10)->by($request->ip()),
                Limit::perMinutes(15, 10)->by($request->ip().'|'.$login),
            ];
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinutes(15, 10)->by($request->ip());
        });

        foreach ([Activity::class, ArmorItem::class, ArmorSkill::class, Branch::class, Mob::class, Skill::class, SkillMedia::class, Weapon::class, WeaponLine::class, WeaponSkill::class] as $model) {
            $model::saved(fn () => CatalogCache::invalidate());
            $model::deleted(fn () => CatalogCache::invalidate());
        }

        View::composer('*', function ($view): void {
            $currentUser = auth()->user();

            if ($currentUser?->isAdmin()) {
                $accessKey = session(EnsureAdmin::ACCESS_KEY_SESSION);

                if (! $accessKey) {
                    $accessKey = Str::random(40);
                    session([EnsureAdmin::ACCESS_KEY_SESSION => $accessKey]);
                }

                URL::defaults([EnsureAdmin::ROUTE_PARAMETER => $accessKey]);
            }

            $view->with('currentUser', $currentUser);
            $view->with('isAdmin', (bool) $currentUser?->isAdmin());
        });
    }
}

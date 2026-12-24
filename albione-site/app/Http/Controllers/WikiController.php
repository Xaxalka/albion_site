<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ArmorItem;
use App\Models\Build;
use App\Models\Mob;
use App\Models\WeaponLine;
use App\Support\CatalogCache;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class WikiController extends Controller
{
    public function index(): View
    {
        $catalog = CatalogCache::remember('wiki.index', 30, fn () => [
            'weaponLines' => WeaponLine::with(['weapons' => fn ($query) => $query->orderBy('id')])->has('weapons')->orderBy('name')->get(),
            'armor' => ArmorItem::orderBy('id')->get()->groupBy('material'),
            'mobs' => Mob::orderByDesc('fame')->orderBy('name')->limit(6)->get(),
            'activities' => Activity::orderBy('sort')->orderBy('name')->get(),
        ]);

        return view('wiki', $catalog + [
            'kit' => $this->kitOfTheDay($catalog['weaponLines']->flatMap->weapons, $catalog['armor']->flatten()),
            'builds' => Build::with(['user', 'weapon'])->latest()->latest('id')->limit(6)->get(),
        ]);
    }

    /**
     * A player's build that changes daily or, until there are any, a set put
     * together from the catalogue. The date is the seed, so everyone sees the same one.
     */
    private function kitOfTheDay(Collection $weapons, Collection $armor): Build
    {
        $pick = fn (Collection $items, string $slot) => $items->isEmpty()
            ? null
            : $items->values()[crc32(now()->toDateString().$slot) % $items->count()];

        $builds = Build::whereNotNull('weapon_id')->orderBy('id')->pluck('id');

        if ($builds->isNotEmpty()) {
            return Build::with(['user', 'weapon', 'head', 'chest', 'feet'])->findOrFail($pick($builds, 'build'));
        }

        $pictured = fn ($item) => filled($item->icon ?: $item->image);
        $kit = new Build;
        $kit->weapon()->associate($pick($weapons->filter($pictured), 'weapon'));

        foreach (['head', 'chest', 'feet'] as $slot) {
            $kit->{$slot}()->associate($pick($armor->where('slot', $slot)->filter($pictured), $slot));
        }

        return $kit;
    }

    public function activities(): View
    {
        return view('activities', ['activities' => Activity::orderBy('sort')->orderBy('name')->get()]);
    }
}

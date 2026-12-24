<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ArmorItem;
use App\Models\Build;
use App\Models\Mob;
use App\Models\WeaponLine;
use App\Support\CatalogCache;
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
            'builds' => Build::with(['user', 'weapon'])->latest()->latest('id')->limit(6)->get(),
        ]);
    }

    public function activities(): View
    {
        return view('activities', ['activities' => Activity::orderBy('sort')->orderBy('name')->get()]);
    }
}

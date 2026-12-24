<?php

namespace App\Http\Controllers;

use App\Support\CatalogCache;
use App\Models\WeaponLine;
use App\Models\Skill;

class WeaponLineController extends Controller
{
    /**
     * Weapon lines are part of the weapon catalogue; old links lead there.
     */
    public function index()
    {
        return redirect()->route('weapons.index');
    }

    public function show(string $slug)
    {
        $locale = app()->getLocale();

        $line = CatalogCache::remember("weapon-lines.show:{$slug}:{$locale}", 10, function () use ($slug) {
            return WeaponLine::with(['weapons' => fn ($query) => $query->orderBy('name')])
                ->where('slug', $slug)
                ->firstOrFail();
        });

        $branch = $line->branch;
        $skills = $branch
            ? Skill::with('media')->where('branch_id', $branch->id)->orderBy('sort')->get()->groupBy('slot')
            : collect();

        $skillGroups = [
            'Q' => $skills->get('Q', collect()),
            'W' => $skills->get('W', collect()),
            'E' => $skills->get('E', collect()),
            'P' => $skills->get('P', collect()),
        ];

        return view('weapon-lines.show', compact('line', 'skillGroups'));
    }
}

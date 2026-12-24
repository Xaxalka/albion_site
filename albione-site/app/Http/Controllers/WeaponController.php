<?php

namespace App\Http\Controllers;

use App\Support\CatalogCache;
use App\Models\Weapon;
use App\Models\WeaponLine;
use App\Services\WeaponSkillService;
use Illuminate\Http\Request;

class WeaponController extends Controller
{
    public function index(Request $request)
    {
        $lines = CatalogCache::remember('weapons.index', 10, fn () => WeaponLine::with(['weapons' => fn ($query) => $query->orderBy('name')])
            ->has('weapons')
            ->orderBy('name')
            ->get());

        $selectedLine = $lines->firstWhere('id', $request->integer('weapon_line_id'));

        return view('weapons.index', compact('lines', 'selectedLine'));
    }

    public function show(string $slug, WeaponSkillService $weaponSkillService)
    {
        $weapon = CatalogCache::remember("weapons.show:{$slug}", 10, function () use ($slug) {
            return Weapon::with(['branch.skills.media', 'weaponLine', 'weaponSkill.media'])
                ->where('slug', $slug)
                ->firstOrFail();
        });

        $skillGroups = $weaponSkillService->getBranchSkillsForWeapon($weapon->id);
        $related = Weapon::where('weapon_line_id', $weapon->weapon_line_id)->whereKeyNot($weapon->id)->orderBy('name')->get();

        return view('weapons.show', compact('weapon', 'skillGroups', 'related'));
    }
}

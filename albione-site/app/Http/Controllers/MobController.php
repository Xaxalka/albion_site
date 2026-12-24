<?php

namespace App\Http\Controllers;

use App\Support\CatalogCache;
use App\Models\Mob;
use Illuminate\Http\Request;

class MobController extends Controller
{
    private const PER_PAGE = 24;

    public function index(Request $request)
    {
        $tier = $request->filled('tier') ? $request->integer('tier') : null;
        $faction = $request->string('faction')->toString();
        $attackType = $request->string('attack_type')->toString();
        $dangerState = $request->string('danger_state')->toString();

        $mobs = Mob::query()
            ->when($tier !== null, fn ($query) => $query->where('tier', $tier))
            ->when($faction !== '', fn ($query) => $query->where('faction', $faction))
            ->when($attackType !== '', fn ($query) => $query->where('attack_type', $attackType))
            ->when($dangerState !== '', fn ($query) => $query->where('danger_state', $dangerState))
            ->withCount(['spells', 'lootEntries'])
            ->orderBy('tier')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        if ($mobs->currentPage() > $mobs->lastPage()) {
            return redirect()->to($mobs->url($mobs->lastPage()));
        }

        $options = CatalogCache::remember('mobs.filters', 10, fn () => [
            'tiers' => $this->filterOptions('tier'),
            'factions' => $this->filterOptions('faction'),
            'attackTypes' => $this->filterOptions('attack_type'),
            'dangerStates' => $this->filterOptions('danger_state'),
        ]);

        return view('mobs.index', $options + [
            'mobs' => $mobs,
            'selectedTier' => $tier,
            'selectedFaction' => $faction,
            'selectedAttackType' => $attackType,
            'selectedDangerState' => $dangerState,
        ]);
    }

    public function show(string $slug)
    {
        $mob = CatalogCache::remember("mobs.show:{$slug}", 10, function () use ($slug) {
            return Mob::with(['spells', 'lootEntries'])->where('slug', $slug)->firstOrFail();
        });

        return view('mobs.show', compact('mob'));
    }

    private function filterOptions(string $column)
    {
        return Mob::query()->whereNotNull($column)->where($column, '!=', '')->distinct()->orderBy($column)->pluck($column);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ArmorItem;
use App\Models\Build;
use App\Models\Mob;
use App\Models\Weapon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SearchController extends Controller
{
    private const LIMIT = 24;

    public function __invoke(Request $request): View
    {
        $q = Str::limit(trim($request->string('q')->toString()), 100, '');

        $results = $q === '' ? [] : [
            'weapons' => $this->find(Weapon::class, $q),
            'armor' => $this->find(ArmorItem::class, $q),
            'mobs' => $this->find(Mob::class, $q),
            'builds' => $this->find(Build::class, $q, ['name']),
            'activities' => $this->find(Activity::class, $q),
        ];

        return view('search', compact('q', 'results'));
    }

    private function find(string $model, string $q, array $columns = ['name', 'name_ru']): Collection
    {
        return $model::query()
            ->where(function ($query) use ($q, $columns) {
                foreach ($columns as $column) {
                    // "!" escapes the wildcards, so "100%" is searched literally
                    $query->orWhereRaw("{$column} like ? escape '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%']);
                }
            })
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get();
    }
}

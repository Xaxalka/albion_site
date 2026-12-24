<?php

namespace App\Http\Controllers;

use App\Models\ArmorItem;
use App\Models\Build;
use App\Models\Mob;
use App\Models\Weapon;
use App\Models\WeaponLine;
use App\Support\CatalogCache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WikiController extends Controller
{
    public function index(): View
    {
        $locale = app()->getLocale();

        $data = CatalogCache::remember("wiki.index:{$locale}", 30, function () use ($locale) {
            $isRu = $locale === 'ru';
            $mobs = Mob::with('spells')
                ->orderByDesc('fame')
                ->orderBy('name')
                ->limit(6)
                ->get()
                ->map(fn (Mob $mob) => [
                    'name' => $mob->display_name,
                    'meta' => collect([$mob->tier ? "T{$mob->tier}" : null, Str::headline(strtolower((string) $mob->faction))])->filter()->implode(' · '),
                    'fame' => $mob->fame,
                    'skills' => $mob->spells->where('unique_name', '!=', 'MOB_SPEAK')->map->display_name->unique()->take(4)->values(),
                    'url' => route('mobs.show', $mob->slug),
                ]);

            $weaponLines = WeaponLine::with(['weapons' => fn ($query) => $query->orderBy('name')])
                ->has('weapons')
                ->orderBy('name')
                ->get()
                ->map(fn (WeaponLine $line) => [
                    'name' => $line->display_name,
                    'url' => route('weapon-lines.show', $line->slug),
                    'weapons' => $line->weapons->map(fn (Weapon $weapon) => [
                        'name' => $weapon->display_name,
                        'url' => route('weapons.show', $weapon->slug),
                    ]),
                ]);

            $armorCounts = ArmorItem::selectRaw('material, count(*) as total')->groupBy('material')->pluck('total', 'material');
            $armors = collect(ArmorItem::MATERIALS)
                ->filter(fn (string $material) => $armorCounts->has($material))
                ->map(fn (string $material) => [
                    'name' => ArmorItem::materialLabel($material),
                    'count' => (int) $armorCounts[$material],
                    'url' => route('armor.index', ['material' => $material]),
                ])
                ->values();

            $contents = [
                [
                    'name' => 'Stalker Corrupted Dungeon',
                    'icon' => 'https://render.albiononline.com/v1/item/T4_Cape%20ITEM.png',
                    'description' => $isRu ? 'Соло PvP/PvE активность с вторжениями игроков и сокровищами.' : 'A solo PvP/PvE activity with invasions and treasure.',
                    'gallery' => [
                        'https://assets.albiononline.com/uploads/media/default/media/638cc8a50d338716219900.jpg',
                        'https://assets.albiononline.com/uploads/media/default/media/611fc4c656b0a164431214.jpg',
                    ],
                ],
                [
                    'name' => 'Avalonian Roads',
                    'icon' => 'https://render.albiononline.com/v1/item/T8_Bag.png',
                    'description' => $isRu ? 'Извилистые дорожки для групп, где можно найти хейты, сундуки и данжи.' : 'Twisting group routes full of hides, chests, and dungeons.',
                    'gallery' => [
                        'https://assets.albiononline.com/uploads/media/default/media/5f1a0bc63f7a4421696362.jpg',
                        'https://assets.albiononline.com/uploads/media/default/media/5f1a0bc90d0d4421696364.jpg',
                    ],
                ],
                [
                    'name' => 'Hellgates 2v2',
                    'icon' => 'https://render.albiononline.com/v1/item/T6_TOKEN_SPECIAL_FAME.png',
                    'description' => $isRu ? 'Интенсивные дуэли пар в огненных аренах, сочетающие PvP и PvE.' : 'Intense 2v2 battles in fiery arenas combining PvP and PvE.',
                    'gallery' => [
                        'https://assets.albiononline.com/uploads/media/default/media/5fbdcb936e6de125306799.jpg',
                        'https://assets.albiononline.com/uploads/media/default/media/5fbdcb946e6de125306800.jpg',
                    ],
                ],
            ];

            return compact('mobs', 'weaponLines', 'armors', 'contents');
        });

        $data['builds'] = Build::latest()->latest('id')->limit(6)->get()->map(fn (Build $build) => [
            'name' => $build->name,
            'description' => Str::limit((string) $build->description, 200),
            'tags' => [__('ui.builds.modes.'.$build->mode), __('ui.builds.parties.'.$build->party)],
            'url' => route('builds.show', $build),
        ]);

        return view('wiki', $data);
    }
}

@extends('layouts.app')
@php
    $title = $mob->display_name;

    $formatValue = function ($value) {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_float($value) || (is_numeric($value) && str_contains((string) $value, '.'))) {
            return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
        }

        return (string) $value;
    };

    $generalStats = [
        'fame' => $mob->fame,
        'ability_power' => $mob->ability_power,
        'hitpoints_max' => $mob->hitpoints_max,
        'hitpoints_regeneration' => $mob->hitpoints_regeneration,
        'energy_max' => $mob->energy_max,
        'energy_regeneration' => $mob->energy_regeneration,
    ];

    $combatStats = [
        'attack_damage' => $mob->attack_damage,
        'attack_range' => $mob->attack_range,
        'physical_armor' => $mob->physical_armor,
        'magic_resistance' => $mob->magic_resistance,
        'crowd_control_resistance' => $mob->crowd_control_resistance,
        'move_speed' => $mob->move_speed,
        'attack_speed' => $mob->attack_speed,
        'attack_move_speed' => $mob->attack_move_speed,
        'melee_attack_damage_time' => $mob->melee_attack_damage_time,
        'aggro_radius' => $mob->aggro_radius,
        'pursuit_radius' => $mob->pursuit_radius,
        'alert_radius' => $mob->alert_radius,
        'collision_radius' => $mob->collision_radius,
        'attack_collision_radius' => $mob->attack_collision_radius,
    ];

    $phaseLabel = function (string $phase): string {
        return match ($phase) {
            'DeathSpells' => app()->getLocale() === 'ru' ? 'При смерти' : 'On death',
            default => app()->getLocale() === 'ru' ? 'Обычные умения' : 'Regular abilities',
        };
    };

    $labelValue = fn (?string $value) => \App\Support\GameLabel::of($value);

    $humanizeTechnicalName = function (?string $value) use ($labelValue): ?string {
        if (! filled($value)) {
            return null;
        }

        $value = (string) $value;
        $clean = preg_replace('/^T\d+_/', '', $value) ?: $value;
        $clean = str_replace(
            ['MOB_', 'BOSS_', 'MINIBOSS_', 'ELITE_', 'EXP_'],
            '',
            $clean
        );

        return $labelValue($clean);
    };

    $entryTypeLabel = function (string $type): string {
        return match ($type) {
            'Harvestable' => app()->getLocale() === 'ru' ? 'Ресурс / сбор' : 'Harvest',
            'LootListReference' => app()->getLocale() === 'ru' ? 'Таблица лута' : 'Loot table',
            'Item' => app()->getLocale() === 'ru' ? 'Предмет' : 'Item',
            default => \Illuminate\Support\Str::headline($type),
        };
    };

    $humanizeDropName = function (?string $value): string {
        if (! filled($value)) {
            return '—';
        }

        $locale = app()->getLocale();
        $value = (string) $value;

        $exact = [
            'DEADRAT' => ['en' => 'Dead Rat', 'ru' => 'Тушка крысы'],
            'FIBER_CRITTER' => ['en' => 'Fiber', 'ru' => 'Волокно'],
            'FIBER_GUARDIAN_RED' => ['en' => 'Rare Fiber', 'ru' => 'Редкое волокно'],
            'HIDE_CRITTER' => ['en' => 'Hide', 'ru' => 'Шкура'],
            'HIDE_FOREST' => ['en' => 'Forest Hide', 'ru' => 'Лесная шкура'],
            'HIDE_GUARDIAN' => ['en' => 'Guardian Hide', 'ru' => 'Шкура хранителя'],
            'HIDE_HIGHLAND' => ['en' => 'Highland Hide', 'ru' => 'Шкура нагорья'],
            'HIDE_MOUNTAIN' => ['en' => 'Mountain Hide', 'ru' => 'Горная шкура'],
            'HIDE_STEPPE' => ['en' => 'Steppe Hide', 'ru' => 'Степная шкура'],
            'HIDE_SWAMP' => ['en' => 'Swamp Hide', 'ru' => 'Болотная шкура'],
            'ORE_CRITTER_DEAD' => ['en' => 'Ore', 'ru' => 'Руда'],
            'ORE_CRITTER_GREEN' => ['en' => 'Enchanted Ore', 'ru' => 'Зачарованная руда'],
            'ORE_CRITTER_RED' => ['en' => 'Rare Ore', 'ru' => 'Редкая руда'],
            'ORE_GUARDIAN_RED' => ['en' => 'Guardian Ore', 'ru' => 'Руда хранителя'],
            'ROCK_CRITTER_DEAD' => ['en' => 'Stone', 'ru' => 'Камень'],
            'ROCK_CRITTER_GREEN' => ['en' => 'Enchanted Stone', 'ru' => 'Зачарованный камень'],
            'ROCK_CRITTER_RED' => ['en' => 'Rare Stone', 'ru' => 'Редкий камень'],
            'ROCK_GUARDIAN_RED' => ['en' => 'Guardian Stone', 'ru' => 'Камень хранителя'],
            'WOOD_CRITTER_DEAD' => ['en' => 'Wood', 'ru' => 'Древесина'],
            'WOOD_CRITTER_GREEN' => ['en' => 'Enchanted Wood', 'ru' => 'Зачарованная древесина'],
            'WOOD_CRITTER_RED' => ['en' => 'Rare Wood', 'ru' => 'Редкая древесина'],
            'WOOD_GUARDIAN_RED' => ['en' => 'Guardian Wood', 'ru' => 'Древесина хранителя'],
            'SILVERCOINS_LOOT_STANDARD' => ['en' => 'Silver', 'ru' => 'Серебро'],
            'SILVERCOINS_LOOT_STANDARD_BOSS' => ['en' => 'Silver', 'ru' => 'Серебро'],
            'SILVERCOINS_LOOT_STANDARD_MINIBOSS' => ['en' => 'Silver', 'ru' => 'Серебро'],
            'SILVERCOINS_LOOT_STANDARD_TRASH' => ['en' => 'Silver', 'ru' => 'Серебро'],
            'SILVERCOINS_LOOT_VETERAN' => ['en' => 'Veteran Silver', 'ru' => 'Серебро ветерана'],
            'SILVERCOINS_LOOT_VETERAN_BOSS' => ['en' => 'Veteran Silver', 'ru' => 'Серебро ветерана'],
            'SILVERCOINS_LOOT_VETERAN_MINIBOSS' => ['en' => 'Veteran Silver', 'ru' => 'Серебро ветерана'],
            'SILVERCOINS_LOOT_VETERAN_TRASH' => ['en' => 'Veteran Silver', 'ru' => 'Серебро ветерана'],
            'SILVERCOINS_LOOT_ELITE' => ['en' => 'Elite Silver', 'ru' => 'Серебро элиты'],
            'SILVERCOINS_LOOT_ELITE_BOSS' => ['en' => 'Elite Silver', 'ru' => 'Серебро элиты'],
            'SILVERCOINS_LOOT_ELITE_MINIBOSS' => ['en' => 'Elite Silver', 'ru' => 'Серебро элиты'],
            'SILVERCOINS_LOOT_ELITE_TRASH' => ['en' => 'Elite Silver', 'ru' => 'Серебро элиты'],
            'CHEST_SILVERCOINS_LOOT_STANDARD' => ['en' => 'Chest Silver', 'ru' => 'Серебро из сундука'],
            'CHEST_EXP_SILVERCOINS_LOOT_STANDARD' => ['en' => 'Expedition Chest Silver', 'ru' => 'Серебро из сундука экспедиции'],
            'CHEST_EXP_SILVERCOINS_LOOT_VETERAN' => ['en' => 'Veteran Expedition Chest Silver', 'ru' => 'Серебро из сундука экспедиции ветерана'],
            'LOOT_MORGANA_FURNITURE' => ['en' => 'Morgana Furniture', 'ru' => 'Мебель Морганы'],
            'LOOT_KEEPER_FURNITURE' => ['en' => 'Keeper Furniture', 'ru' => 'Мебель хранителей'],
            'LOOT_HERETIC_FURNITURE' => ['en' => 'Heretic Furniture', 'ru' => 'Мебель еретиков'],
            'HELL_ESSENCE_LOOT' => ['en' => 'Hell Essence', 'ru' => 'Адская эссенция'],
            'HELL_FRAGMENT_LOOT' => ['en' => 'Hell Runes and Souls', 'ru' => 'Адские руны и души'],
            'T4_ESSENCE_LOOT' => ['en' => 'Essence', 'ru' => 'Эссенция'],
            'T5_ESSENCE_LOOT' => ['en' => 'Essence', 'ru' => 'Эссенция'],
            'T6_ESSENCE_LOOT' => ['en' => 'Essence', 'ru' => 'Эссенция'],
            'T7_ESSENCE_LOOT' => ['en' => 'Essence', 'ru' => 'Эссенция'],
            'T8_ESSENCE_LOOT' => ['en' => 'Essence', 'ru' => 'Эссенция'],
            'T4_FRAGMENT_LOOT' => ['en' => 'Runes and Souls', 'ru' => 'Руны и души'],
            'T5_FRAGMENT_LOOT' => ['en' => 'Runes and Souls', 'ru' => 'Руны и души'],
            'T6_FRAGMENT_LOOT' => ['en' => 'Runes and Souls', 'ru' => 'Руны и души'],
            'T7_FRAGMENT_LOOT' => ['en' => 'Runes and Souls', 'ru' => 'Руны и души'],
            'T8_FRAGMENT_LOOT' => ['en' => 'Runes and Souls', 'ru' => 'Руны и души'],
            'T4_GREEN_GEAR_LOOT' => ['en' => 'Green Gear', 'ru' => 'Зелёное снаряжение'],
            'T5_GREEN_GEAR_LOOT' => ['en' => 'Green Gear', 'ru' => 'Зелёное снаряжение'],
            'T6_GREEN_GEAR_LOOT' => ['en' => 'Green Gear', 'ru' => 'Зелёное снаряжение'],
            'T7_GREEN_GEAR_LOOT' => ['en' => 'Green Gear', 'ru' => 'Зелёное снаряжение'],
            'T8_GREEN_GEAR_LOOT' => ['en' => 'Green Gear', 'ru' => 'Зелёное снаряжение'],
            'T4_BLUE_GEAR_LOOT' => ['en' => 'Blue Gear', 'ru' => 'Синее снаряжение'],
            'T5_BLUE_GEAR_LOOT' => ['en' => 'Blue Gear', 'ru' => 'Синее снаряжение'],
            'T6_BLUE_GEAR_LOOT' => ['en' => 'Blue Gear', 'ru' => 'Синее снаряжение'],
            'T7_BLUE_GEAR_LOOT' => ['en' => 'Blue Gear', 'ru' => 'Синее снаряжение'],
            'T8_BLUE_GEAR_LOOT' => ['en' => 'Blue Gear', 'ru' => 'Синее снаряжение'],
        ];

        if (isset($exact[$value])) {
            return $exact[$value][$locale] ?? $exact[$value]['en'];
        }

        $clean = preg_replace('/^T\d+_/', '', $value) ?: $value;
        $clean = str_replace(
            ['UNIQUE_', 'FARM_', 'FURNITUREITEM_', 'MOB_', 'LOOT_', 'DIRECTLOOTDROP_', 'CHEST_', '_LOOT'],
            '',
            $clean
        );
        $clean = str_replace('_', ' ', \Illuminate\Support\Str::lower($clean));

        return \Illuminate\Support\Str::title(trim($clean));
    };

    $chanceLabel = function ($entry) use ($formatValue) {
        if ($entry->entry_type === 'Harvestable' && filled($entry->reference_name) && str_contains($entry->reference_name, 'SILVERCOINS')) {
            return '100%';
        }

        if ($entry->entry_type === 'Harvestable' && $entry->chance === null) {
            return '100%';
        }

        if ($entry->chance === null || $entry->chance === '') {
            return '—';
        }

        $chance = (float) $entry->chance;

        // Above 1 the value is not a probability but how many times the list is rolled on average
        if ($chance > 1) {
            return __('ui.mobs.chance_average', ['count' => $formatValue(round($chance, $chance < 10 ? 1 : 0))]);
        }

        return $chance < 0.0001 ? __('ui.mobs.chance_tiny') : $formatValue(round($chance * 100, 2)).'%';
    };

    $lootSummary = function ($entry) use ($humanizeDropName): ?string {
        if ($entry->entry_type !== 'LootListReference') {
            return null;
        }

        $definition = data_get($entry->details, 'definition', []);

        if (! is_array($definition) || $definition === []) {
            return null;
        }

        $items = collect($definition)
            ->flatMap(function (array $node) {
                if (($node['tag'] ?? null) === 'Item') {
                    return [$node];
                }

                return collect($node['children'] ?? [])
                    ->filter(fn (array $child) => ($child['tag'] ?? null) === 'Item')
                    ->values();
            })
            ->take(3)
            ->map(function (array $item) use ($humanizeDropName) {
                $type = (string) data_get($item, 'attributes.type', '');
                $amount = data_get($item, 'attributes.amount');

                return trim($humanizeDropName($type).($amount ? ' x'.$amount : ''));
            })
            ->filter()
            ->values();

        if ($items->isEmpty()) {
            return null;
        }

        return $items->implode(', ');
    };
@endphp

@section('content')
<header class="page-head">
    <p><a href="{{ route('mobs.index') }}">{{ __('ui.actions.back_to_mobs') }}</a></p>
    <h1>{{ $mob->display_name }}</h1>
    <div class="actions">
        <x-tier :tier="$mob->tier" />
        <span>{{ collect([$mob->faction, $mob->attack_type, $mob->danger_state])->map($labelValue)->filter()->implode(', ') }}</span>
    </div>
</header>

<section class="stack">
    <h2>{{ __('ui.mobs.stats') }}</h2>
    <dl class="facts">
        @foreach($generalStats + $combatStats as $key => $value)
            @continue($value === null)
            <div><dt>{{ __('ui.mobs.stats_labels.'.$key) }}</dt><dd>{{ $formatValue($value) }}</dd></div>
        @endforeach
        @if($mob->npc_hostility)
            <div><dt>{{ __('ui.mobs.behavior') }}</dt><dd>{{ $labelValue($mob->npc_hostility) }}</dd></div>
        @endif
        <div><dt>ID</dt><dd>{{ $mob->unique_name }}</dd></div>
    </dl>
</section>

<section class="stack">
    <h2>{{ __('ui.mobs.spells') }}</h2>
    @if($mob->spells->isEmpty())
        <p class="muted">{{ __('ui.mobs.no_spells') }}</p>
    @else
        <ul class="rows">
            @foreach($mob->spells as $spell)
                <li>
                    <div class="rows__main">
                        <strong>{{ $spell->display_name }}</strong>
                        @if($spell->display_saytext)<p class="muted">«{{ $spell->display_saytext }}»</p>@endif
                    </div>
                    <span class="muted">{{ $phaseLabel($spell->phase) }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>

<section class="stack">
    <h2>{{ __('ui.mobs.loot') }}</h2>
    @if($mob->lootEntries->isEmpty())
        <p class="muted">{{ __('ui.mobs.no_loot') }}</p>
    @else
        <div class="table-scroll">
            <table>
                <thead><tr>
                    <th>{{ __('ui.mobs.reference') }}</th>
                    <th class="hide-small">{{ __('ui.mobs.entry_type') }}</th>
                    <th class="num">{{ __('ui.mobs.amount') }}</th>
                    <th class="num">{{ __('ui.mobs.chance') }}</th>
                </tr></thead>
                <tbody>
                @foreach($mob->lootEntries as $entry)
                    <tr>
                        <td>
                            {{ $humanizeDropName($entry->reference_name) }}
                            @if($summary = $lootSummary($entry))<div class="muted">{{ $summary }}</div>@endif
                        </td>
                        <td class="hide-small">{{ $entryTypeLabel($entry->entry_type) }}</td>
                        <td class="num">{{ $entry->amount ?: ($entry->tier ? 'T'.$entry->tier : '—') }}</td>
                        <td class="num">{{ $chanceLabel($entry) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection

@extends('layouts.app')

@section('content')
<section class="opening">
    <div class="opening__text">
        <h1>{{ __('ui.wiki.hero_title') }}</h1>
        <p class="muted">{{ __('ui.wiki.hero_text') }}</p>
        <form class="big-search" method="GET" action="{{ route('search') }}" role="search">
            <input type="search" name="q" aria-label="{{ __('ui.search.label') }}" placeholder="{{ __('ui.search.placeholder') }}" required>
            <button type="submit">{{ __('ui.search.submit') }}</button>
        </form>
    </div>

    @if($kit->weapon)
    <aside class="kit" aria-labelledby="kit-title">
        <h2 id="kit-title">{{ $kit->exists ? __('ui.wiki.kit_build', ['name' => $kit->name]) : __('ui.wiki.kit_catalog') }}</h2>
        <div class="kit__grid">
            @foreach($kit->pieces() as $slot => [$item, $url])
                <x-slot-item :name="$item?->display_name ?? __('ui.builds.empty_slot')" :url="$url" :icon="$item?->icon ?: $item?->image" />
            @endforeach
        </div>
        <div class="kit__foot">
            @if($kit->exists)
                <p class="muted">{{ __('ui.builds.author') }}: {{ $kit->user->name }}</p>
                <a class="btn btn--quiet" href="{{ route('builds.show', $kit) }}">{{ __('ui.wiki.kit_open') }}</a>
            @else
                <p class="muted">{{ __('ui.wiki.kit_note') }}</p>
                <a class="btn btn--quiet" href="{{ route('builds.create', $kit->only(['weapon_id', 'head_id', 'chest_id', 'feet_id'])) }}">{{ __('ui.wiki.kit_use') }}</a>
            @endif
        </div>
    </aside>
    @endif
</section>

@if($weaponLines->isEmpty() && $armor->isEmpty())
    <p class="muted">{{ __('ui.wiki.catalog_empty') }}</p>
@endif

@if($weaponLines->isNotEmpty())
<section class="stack">
    <div class="section-row"><h2>{{ __('ui.nav.weapons') }}</h2><a href="{{ route('weapons.index') }}">{{ __('ui.wiki.all_weapons') }}</a></div>
    <div class="lines">
        @foreach($weaponLines->sortBy('display_name') as $line)
            <x-line :name="$line->display_name" :url="route('weapon-lines.show', $line->slug)" :icon="$line->weapons->first()->icon ?: $line->weapons->first()->image" />
        @endforeach
    </div>
</section>
@endif

@if($armor->isNotEmpty())
<section class="stack">
    <div class="section-row"><h2>{{ __('ui.nav.armor') }}</h2><a href="{{ route('armor.index') }}">{{ __('ui.wiki.all_armor') }}</a></div>
    <div class="lines lines--three">
        @foreach(\App\Models\ArmorItem::MATERIALS as $material)
            @foreach(['head', 'chest', 'feet'] as $slot)
                @continue(! $piece = $armor->get($material)?->where('slot', $slot)->last())
                <x-line :name="\App\Models\ArmorItem::pieceLabel($material, $slot)" :note="\App\Models\ArmorItem::materialLabel($material)" :url="route('armor.index', compact('material', 'slot'))" :icon="$piece->icon ?: $piece->image" />
            @endforeach
        @endforeach
    </div>
</section>
@endif

<div class="split">
    <section class="stack">
        <div class="section-row"><h2>{{ __('ui.wiki.top_mobs') }}</h2><a href="{{ route('mobs.index') }}">{{ __('ui.wiki.all_mobs') }}</a></div>
        <ul class="rows">
            @forelse($mobs as $mob)
                <li>
                    <x-tier :tier="$mob->tier" />
                    <div class="rows__main"><a href="{{ route('mobs.show', $mob->slug) }}">{{ $mob->display_name }}</a><div class="muted">{{ \App\Support\GameLabel::of($mob->faction) }}</div></div>
                    @if($mob->fame !== null)<span>{{ __('ui.wiki.fame', ['count' => number_format($mob->fame, 0, '', ' ')]) }}</span>@endif
                </li>
            @empty
                <li class="muted">{{ __('ui.wiki.catalog_empty') }}</li>
            @endforelse
        </ul>
    </section>

    <div>
    <section class="stack">
        <div class="section-row"><h2>{{ __('ui.wiki.new_builds') }}</h2><a href="{{ route('builds.index') }}">{{ __('ui.wiki.all_builds') }}</a></div>
        @if($builds->isEmpty())
            <p>{{ __('ui.wiki.builds_empty') }}</p>
            <div><a class="btn" href="{{ route('builds.create') }}">{{ __('ui.builds.create') }}</a></div>
        @else
            <ul class="rows">
                @foreach($builds as $build)
                    <li>
                        <div class="rows__main"><a href="{{ route('builds.show', $build) }}">{{ $build->name }}</a><div class="muted">{{ $build->weapon?->display_name ?? $build->user->name }}</div></div>
                        <span>{{ __('ui.builds.modes.'.$build->mode) }}, {{ \Illuminate\Support\Str::lower(__('ui.builds.parties.'.$build->party)) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if($activities->isNotEmpty())
    <section class="stack">
        <div class="section-row"><h2>{{ __('ui.nav.activities') }}</h2><a href="{{ route('activities.index') }}">{{ __('ui.wiki.all_activities') }}</a></div>
        <ul class="rows">
            @foreach($activities->take(5) as $activity)
                <li><div class="rows__main"><a href="{{ route('activities.index') }}#activity-{{ $activity->id }}">{{ $activity->display_name }}</a><p class="muted">{{ \Illuminate\Support\Str::limit($activity->display_description, 110) }}</p></div></li>
            @endforeach
        </ul>
    </section>
    @endif
    </div>
</div>

<section class="stack">
    <h2>{{ __('ui.wiki.guild.heroes') }}</h2>
    <ul class="members">
        @foreach(['Xaxalka' => 'xaxalka', 'Nothing1231' => 'nothing', '@Xaxalka' => 'herald', '@Noname_12312' => 'noname'] as $member => $key)
            <li><strong>{{ $member }}</strong><p class="muted">{{ __('ui.wiki.guild.'.$key) }}</p></li>
        @endforeach
    </ul>
</section>
@endsection

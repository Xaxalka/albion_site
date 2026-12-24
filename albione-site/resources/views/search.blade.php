@extends('layouts.app')
@php($title = $q !== '' ? __('ui.search.title', ['q' => $q]) : __('ui.search.label'))
@php($found = collect($results)->sum(fn ($group) => $group->count()))

@section('content')
<header class="page-head">
    <h1>{{ $title }}</h1>
    <form class="big-search" method="GET" action="{{ route('search') }}" role="search">
        <input type="search" name="q" value="{{ $q }}" maxlength="100" aria-label="{{ __('ui.search.label') }}" placeholder="{{ __('ui.search.placeholder') }}" required>
        <button type="submit">{{ __('ui.search.submit') }}</button>
    </form>
</header>

@if($q !== '' && $found === 0)
    <p>{{ __('ui.search.empty') }}</p>
@endif

@foreach(['weapons', 'armor'] as $group)
    @if(($results[$group] ?? collect())->isNotEmpty())
        <section class="stack">
            <h2>{{ __('ui.nav.'.$group) }}</h2>
            <div class="inventory">
                @foreach($results[$group] as $item)
                    <x-slot-item :name="$item->display_name" :url="route($group.'.show', $item->slug)" :icon="$item->icon ?: $item->image" />
                @endforeach
            </div>
        </section>
    @endif
@endforeach

@if(($results['mobs'] ?? collect())->isNotEmpty())
    <section class="stack">
        <h2>{{ __('ui.nav.mobs') }}</h2>
        <ul class="rows">
            @foreach($results['mobs'] as $mob)
                <li><x-tier :tier="$mob->tier" /><div class="rows__main"><a href="{{ route('mobs.show', $mob->slug) }}">{{ $mob->display_name }}</a></div><span class="muted">{{ \App\Support\GameLabel::of($mob->faction) }}</span></li>
            @endforeach
        </ul>
    </section>
@endif

@if(($results['builds'] ?? collect())->isNotEmpty())
    <section class="stack">
        <h2>{{ __('ui.nav.builds') }}</h2>
        <ul class="rows">
            @foreach($results['builds'] as $build)
                <li><div class="rows__main"><a href="{{ route('builds.show', $build) }}">{{ $build->name }}</a></div><span class="muted">{{ __('ui.builds.modes.'.$build->mode) }}</span></li>
            @endforeach
        </ul>
    </section>
@endif

@if(($results['activities'] ?? collect())->isNotEmpty())
    <section class="stack">
        <h2>{{ __('ui.nav.activities') }}</h2>
        <ul class="rows">
            @foreach($results['activities'] as $activity)
                <li><div class="rows__main"><a href="{{ route('activities.index') }}#activity-{{ $activity->id }}">{{ $activity->display_name }}</a></div></li>
            @endforeach
        </ul>
    </section>
@endif
@endsection

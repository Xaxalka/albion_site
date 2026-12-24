@extends('layouts.app')
@php($title = __('ui.weapons.title'))

@section('content')
<header class="page-head"><h1>{{ __('ui.weapons.title') }}</h1></header>

@if($lines->isEmpty())
    <p class="muted">{{ __('ui.wiki.catalog_empty') }}</p>
@else
<nav class="filter filter--long" aria-label="{{ __('ui.weapons.weapon_line') }}">
    <a href="{{ route('weapons.index') }}" @unless($selectedLine) aria-current="true" @endunless>{{ __('ui.weapons.all_lines') }}</a>
    @foreach($lines->sortBy('display_name') as $line)
        <a href="{{ route('weapons.index', ['weapon_line_id' => $line->id]) }}" @if($selectedLine?->is($line)) aria-current="true" @endif>{{ $line->display_name }}</a>
    @endforeach
</nav>

<div>
    @foreach($selectedLine ? [$selectedLine] : $lines->sortBy('display_name') as $line)
        <section class="rack">
            <div>
                <h2>{{ $line->display_name }}</h2>
                <a href="{{ route('weapon-lines.show', $line->slug) }}">{{ __('ui.weapons.line_skills') }}</a>
            </div>
            <div class="inventory">
                @foreach($line->weapons as $weapon)
                    <x-slot-item :name="$weapon->display_name" :url="route('weapons.show', $weapon->slug)" :icon="$weapon->icon ?: $weapon->image" />
                @endforeach
            </div>
        </section>
    @endforeach
</div>
@endif
@endsection

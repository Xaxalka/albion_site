@extends('layouts.app')
@php
    $title = __('ui.mobs.title');
    $filters = [
        'faction' => [$factions, $selectedFaction],
        'attack_type' => [$attackTypes, $selectedAttackType],
        'danger_state' => [$dangerStates, $selectedDangerState],
    ];
@endphp

@section('content')
<header class="page-head"><h1>{{ __('ui.mobs.title') }}</h1></header>

<form class="filter-form" method="GET" action="{{ route('mobs.index') }}">
    <div>
        <label for="tier">{{ __('ui.mobs.tier') }}</label>
        <select id="tier" name="tier">
            <option value="">{{ __('ui.mobs.all') }}</option>
            @foreach($tiers as $tier)<option value="{{ $tier }}" @selected($selectedTier === (int) $tier)>T{{ $tier }}</option>@endforeach
        </select>
    </div>
    @foreach($filters as $name => [$options, $selected])
        <div>
            <label for="{{ $name }}">{{ __('ui.mobs.'.$name) }}</label>
            <select id="{{ $name }}" name="{{ $name }}">
                <option value="">{{ __('ui.mobs.all') }}</option>
                @foreach($options as $option)<option value="{{ $option }}" @selected($selected === $option)>{{ \App\Support\GameLabel::of($option) }}</option>@endforeach
            </select>
        </div>
    @endforeach
    <div class="actions">
        <button type="submit">{{ __('ui.actions.show') }}</button>
        @if($selectedTier || $selectedFaction || $selectedAttackType || $selectedDangerState)<a href="{{ route('mobs.index') }}">{{ __('ui.actions.reset') }}</a>@endif
    </div>
</form>

<section class="stack">
    <p class="muted">{{ __('ui.mobs.found', ['count' => $mobs->total()]) }}</p>
    @if($mobs->isEmpty())
        <p>{{ __('ui.mobs.empty') }}</p>
    @else
        <div class="table-scroll">
            <table>
                <thead><tr>
                    <th>{{ __('ui.mobs.tier') }}</th>
                    <th>{{ __('ui.mobs.name') }}</th>
                    <th class="hide-small">{{ __('ui.mobs.faction') }}</th>
                    <th class="hide-small">{{ __('ui.mobs.attack_type') }}</th>
                    <th class="hide-small">{{ __('ui.mobs.danger_state') }}</th>
                    <th class="num hide-small">{{ __('ui.mobs.health') }}</th>
                    <th class="num">{{ __('ui.mobs.stats_labels.fame') }}</th>
                </tr></thead>
                <tbody>
                @foreach($mobs as $mob)
                    <tr>
                        <td><x-tier :tier="$mob->tier" /></td>
                        <td><a href="{{ route('mobs.show', $mob->slug) }}">{{ $mob->display_name }}</a></td>
                        <td class="hide-small">{{ \App\Support\GameLabel::of($mob->faction) }}</td>
                        <td class="hide-small">{{ \App\Support\GameLabel::of($mob->attack_type) }}</td>
                        <td class="hide-small">{{ \App\Support\GameLabel::of($mob->danger_state) }}</td>
                        <td class="num hide-small">{{ $mob->hitpoints_max === null ? '—' : number_format((float) $mob->hitpoints_max, 0, '', ' ') }}</td>
                        <td class="num">{{ $mob->fame === null ? '—' : number_format($mob->fame, 0, '', ' ') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@include('partials.pagination', ['paginator' => $mobs])
@endsection

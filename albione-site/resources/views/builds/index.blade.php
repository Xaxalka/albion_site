@extends('layouts.app')
@php
    $title = __('ui.builds.title');
    $current = array_filter(['mode' => $mode, 'party' => $party, 'mine' => $mine ? 1 : null]);
    $groups = [
        'mode' => [__('ui.builds.fields.mode'), collect(\App\Models\Build::MODES)->mapWithKeys(fn ($v) => [$v => __('ui.builds.modes.'.$v)])],
        'party' => [__('ui.builds.fields.party'), collect(\App\Models\Build::PARTIES)->mapWithKeys(fn ($v) => [$v => __('ui.builds.parties.'.$v)])],
        'mine' => [__('ui.builds.author'), collect([1 => __('ui.builds.mine')])],
    ];
@endphp

@section('content')
<header class="page-head">
    <div class="page-head__row">
        <h1>{{ __('ui.builds.title') }}</h1>
        <a class="btn" href="{{ route('builds.create') }}">{{ __('ui.builds.create') }}</a>
    </div>
    <p class="muted">{{ __('ui.builds.intro') }}</p>
</header>

<div class="filters">
    @foreach($groups as $name => [$label, $options])
        <nav class="filter" aria-label="{{ $label }}">
            <span class="filter__name">{{ $label }}</span>
            <a href="{{ route('builds.index', \Illuminate\Support\Arr::except($current, $name)) }}" @unless(isset($current[$name])) aria-current="true" @endunless>{{ __('ui.builds.all') }}</a>
            @foreach($options as $value => $text)
                <a href="{{ route('builds.index', [$name => $value] + $current) }}" @if(($current[$name] ?? null) === $value) aria-current="true" @endif>{{ $text }}</a>
            @endforeach
        </nav>
    @endforeach
</div>

@if($builds->isEmpty())
    <p>{{ $current ? __('ui.builds.empty_filter') : __('ui.builds.empty') }}</p>
@else
<div>
    @foreach($builds as $build)
        <article class="rack">
            <div>
                <h2><a href="{{ route('builds.show', $build) }}">{{ $build->name }}</a></h2>
                <p>{{ __('ui.builds.modes.'.$build->mode) }}, {{ \Illuminate\Support\Str::lower(__('ui.builds.parties.'.$build->party)) }}</p>
                <p class="muted">{{ $build->user->name }}</p>
            </div>
            <div class="inventory">
                @foreach($build->pieces() as $slot => [$item, $url])
                    @if($item)<x-slot-item :name="$item->display_name" :url="$url" :icon="$item->icon ?: $item->image" />@endif
                @endforeach
                <x-skill-bar :chosen="\App\Services\BuildSkills::chosen($build)" />
            </div>
        </article>
    @endforeach
</div>
@include('partials.pagination', ['paginator' => $builds])
@endif
@endsection

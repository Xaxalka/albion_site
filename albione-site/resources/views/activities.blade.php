@extends('layouts.app')
@php($title = __('ui.nav.activities'))

@section('content')
<header class="page-head">
    <h1>{{ __('ui.nav.activities') }}</h1>
    <p class="muted">{{ __('ui.activities.intro') }}</p>
</header>
<div>
    @forelse($activities as $activity)
        <article class="activity" id="activity-{{ $activity->id }}">
            <div class="activity__art">@if($activity->image)<img src="{{ $activity->image }}" alt="" loading="lazy" onerror="this.hidden = true">@endif</div>
            <div class="stack" style="align-content:start;">
                <h2>{{ $activity->display_name }}</h2>
                <p class="prose">{{ $activity->display_description }}</p>
            </div>
        </article>
    @empty
        <p class="muted">{{ __('ui.activities.empty') }}</p>
    @endforelse
</div>
@endsection

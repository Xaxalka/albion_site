@extends('layouts.app')
@php
    $title = __('ui.builds.title');
@endphp

@section('content')
<div class="section-header">
    <div class="eyebrow">{{ __('ui.catalog.label') }}</div>
    <h1>{{ __('ui.builds.title') }}</h1>
    <p>{{ __('ui.builds.intro') }}</p>
    <div class="tags">
        <a class="btn" href="{{ route('builds.create') }}">+ {{ __('ui.builds.create') }}</a>
    </div>
</div>

<section class="panel">
    <div class="subtle-title">{{ __('ui.catalog.filter') }}</div>
    <form method="GET" action="{{ route('builds.index') }}" style="margin-top:10px; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); align-items:end;">
        <div>
            <label for="mode">{{ __('ui.builds.fields.mode') }}</label>
            <select id="mode" name="mode">
                <option value="">{{ __('ui.builds.all') }}</option>
                @foreach(\App\Models\Build::MODES as $option)
                    <option value="{{ $option }}" @selected($mode === $option)>{{ __('ui.builds.modes.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="party">{{ __('ui.builds.fields.party') }}</label>
            <select id="party" name="party">
                <option value="">{{ __('ui.builds.all') }}</option>
                @foreach(\App\Models\Build::PARTIES as $option)
                    <option value="{{ $option }}" @selected($party === $option)>{{ __('ui.builds.parties.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="mine">{{ __('ui.builds.author') }}</label>
            <select id="mine" name="mine">
                <option value="">{{ __('ui.builds.all') }}</option>
                <option value="1" @selected($mine)>{{ __('ui.builds.mine') }}</option>
            </select>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <button type="submit">{{ __('ui.actions.apply') }}</button>
            <a class="btn" href="{{ route('builds.index') }}">{{ __('ui.actions.reset') }}</a>
        </div>
    </form>
</section>

<div class="card-grid">
    @forelse($builds as $build)
        <article class="card">
            <h3><a href="{{ route('builds.show', $build) }}" style="color:inherit; text-decoration:none; overflow-wrap:anywhere;">{{ $build->name }}</a></h3>
            <p class="meta" style="margin-top:4px;">{{ $build->user->name }}</p>
            <div class="tags">
                <span class="chip">{{ __('ui.builds.modes.'.$build->mode) }}</span>
                <span class="chip">{{ __('ui.builds.parties.'.$build->party) }}</span>
            </div>
            <p style="margin-top:10px;">{{ $build->weapon?->display_name ?? __('ui.builds.empty_slot') }}</p>
        </article>
    @empty
        <p class="muted">{{ __('ui.builds.empty') }}</p>
    @endforelse
</div>

@if($builds->hasPages())
    <nav class="tags" aria-label="{{ __('ui.builds.pages') }}">
        @if($builds->previousPageUrl())<a class="btn" rel="prev" href="{{ $builds->previousPageUrl() }}">←</a>@endif
        <span class="chip">{{ $builds->currentPage() }} / {{ $builds->lastPage() }}</span>
        @if($builds->nextPageUrl())<a class="btn" rel="next" href="{{ $builds->nextPageUrl() }}">→</a>@endif
    </nav>
@endif
@endsection

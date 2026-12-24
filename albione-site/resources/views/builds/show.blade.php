@extends('layouts.app')
@php
    $title = $build->name . ' — ' . __('ui.builds.title');
@endphp

@section('content')
<div class="section-header">
    <div class="eyebrow">{{ __('ui.builds.title') }}</div>
    <h1 style="overflow-wrap:anywhere;">{{ $build->name }}</h1>
    <p>{{ __('ui.builds.author') }}: {{ $build->user->name }}</p>
    <div class="tags">
        <span class="chip">{{ __('ui.builds.modes.'.$build->mode) }}</span>
        <span class="chip">{{ __('ui.builds.parties.'.$build->party) }}</span>
        <a class="btn" href="{{ route('builds.index') }}">← {{ __('ui.builds.back') }}</a>
    </div>
</div>

<div class="card-grid">
    @foreach($build->pieces() as $slot => [$item, $url])
        <article class="card">
            <div class="meta">{{ __('ui.builds.slots.'.$slot) }}</div>
            @if($item)
                @if($item->icon)
                    <img src="{{ $item->icon }}" alt="" width="88" height="88" loading="lazy" style="margin-top:8px; object-fit:contain;">
                @endif
                <h3 style="margin-top:6px;"><a href="{{ $url }}" style="position:relative; z-index:1; color:inherit;">{{ $item->display_name }}</a></h3>
            @else
                <p style="margin-top:6px;">{{ __('ui.builds.empty_slot') }}</p>
            @endif
        </article>
    @endforeach
</div>

@if($build->description)
    <section class="panel">
        <div class="subtle-title">{{ __('ui.builds.fields.description') }}</div>
        <p style="margin-top:8px; white-space:pre-line; overflow-wrap:anywhere;">{{ $build->description }}</p>
    </section>
@endif

@if($build->isEditableBy($currentUser))
    <div class="tags">
        <a class="btn" href="{{ route('builds.edit', $build) }}">{{ __('ui.builds.edit') }}</a>
        <form method="POST" action="{{ route('builds.destroy', $build) }}" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('ui.builds.confirm_delete') }}">
            @csrf
            @method('DELETE')
            <button type="submit">{{ __('ui.builds.delete') }}</button>
        </form>
    </div>
@endif
@endsection

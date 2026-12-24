@extends('layouts.app')
@php($title = $build->name)

@section('content')
<header class="page-head">
    <p><a href="{{ route('builds.index') }}">{{ __('ui.builds.title') }}</a></p>
    <h1>{{ $build->name }}</h1>
    <p>{{ __('ui.builds.modes.'.$build->mode) }}, {{ \Illuminate\Support\Str::lower(__('ui.builds.parties.'.$build->party)) }}. {{ __('ui.builds.author') }}: {{ $build->user->name }}</p>
</header>

<div class="inventory" style="grid-template-columns:repeat(auto-fill, minmax(140px, 1fr)); max-width:640px;">
    @foreach($build->pieces() as $slot => [$item, $url])
        <x-slot-item :name="$item?->display_name ?? __('ui.builds.empty_slot')" :url="$url" :icon="$item?->icon ?: $item?->image" :note="__('ui.builds.slots.'.$slot)" />
    @endforeach
</div>

<x-skill-bar :chosen="$chosen" />

@if($build->description)
<section class="stack">
    <h2>{{ __('ui.builds.how_to_play') }}</h2>
    <p class="prose">{{ $build->description }}</p>
</section>
@endif

@if($chosen)
<section>
    <h2>{{ __('ui.builds.skills') }}</h2>
    @foreach($chosen as $slot => $skills)
        <section class="skill-group">
            <h3>{{ $build->{$slot}->display_name }}</h3>
            <div>
                @foreach($skills as $group => $skill)<x-skill :skill="$skill" :badge="\App\Services\BuildSkills::GROUPS[$slot][$group]" />@endforeach
            </div>
        </section>
    @endforeach
</section>
@endif

@if($build->isEditableBy($currentUser))
    <div class="actions">
        <a class="btn btn--quiet" href="{{ route('builds.edit', $build) }}">{{ __('ui.builds.edit') }}</a>
        <form method="POST" action="{{ route('builds.destroy', $build) }}" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('ui.builds.confirm_delete') }}">
            @csrf
            @method('DELETE')
            <button class="btn--danger" type="submit">{{ __('ui.builds.delete') }}</button>
        </form>
    </div>
@endif
@endsection

@extends('layouts.app')
@php($title = $line->display_name)
@php($skills = collect($skillGroups)->map(fn ($group) => $group->reject->is_placeholder))

@section('content')
<header class="page-head">
    <p><a href="{{ route('weapons.index') }}">{{ __('ui.weapons.title') }}</a></p>
    <h1>{{ $line->display_name }}</h1>
    @if($line->display_description)<p class="prose">{{ $line->display_description }}</p>@endif
</header>

<div class="inventory">
    @foreach($line->weapons as $weapon)
        <x-slot-item :name="$weapon->display_name" :url="route('weapons.show', $weapon->slug)" :icon="$weapon->icon ?: $weapon->image" />
    @endforeach
</div>

<section class="stack">
    <h2>{{ __('ui.weapons.line_skills') }}</h2>
    @if($skills->flatten()->isEmpty())
        <p class="muted">{{ __('ui.weapons.no_skills') }}</p>
    @else
        <p class="muted">{{ __('ui.skills.hint') }}</p>
        @foreach($skills as $slot => $group)
            @if($group->isNotEmpty())
                <x-skill-group :key="$slot === 'P' ? null : $slot" :title="__('ui.skills.groups.'.$slot)">
                    @foreach($group as $skill)<x-skill :skill="$skill" />@endforeach
                </x-skill-group>
            @endif
        @endforeach
    @endif
</section>
@endsection

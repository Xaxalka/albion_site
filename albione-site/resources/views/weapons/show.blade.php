@extends('layouts.app')
@php
    $title = $weapon->display_name;
    $weaponSkill = $weapon->weaponSkill;
    $media = $weaponSkill?->media;
    $preferredMedia = $media?->firstWhere('type', 'gif') ?? $media?->firstWhere('type', 'image') ?? $media?->first();
    $shared = collect(['Q' => $skillGroups['qSkills'], 'W' => $skillGroups['wSkills'], 'E' => $weaponSkill ? collect() : $skillGroups['eSkills'], 'P' => $skillGroups['passives']])
        ->map(fn ($skills) => $skills->reject->is_placeholder);
@endphp

@section('content')
<header class="item-head">
    @if($weapon->icon || $weapon->image)
        <div class="item-head__art"><img src="{{ $weapon->icon ?: $weapon->image }}" alt="" onerror="this.parentNode.hidden = true"></div>
    @endif
    <div>
        <p><a href="{{ route('weapons.index') }}">{{ __('ui.weapons.title') }}</a>@if($weapon->weaponLine) / <a href="{{ route('weapon-lines.show', $weapon->weaponLine->slug) }}">{{ $weapon->weaponLine->display_name }}</a>@endif</p>
        <h1>{{ $weapon->display_name }}</h1>
        <p class="muted">{{ __('ui.weapons.types.'.$weapon->type) }}</p>
        <p class="prose">{{ $weapon->display_description ?: __('ui.weapons.description_missing') }}</p>
        @if($weapon->author_notes && ! str_starts_with($weapon->author_notes, 'OpenAlbion identifier'))<p class="prose">{{ __('ui.weapons.author_notes') }}: {{ $weapon->author_notes }}</p>@endif
    </div>
</header>

<section class="stack">
    <h2>{{ __('ui.weapons.skills') }}</h2>
    @if(! $weaponSkill && $shared->flatten()->isEmpty())
        <p class="muted">{{ __('ui.weapons.no_skills') }}</p>
    @else
        <p class="muted">{{ __('ui.skills.hint') }}</p>
        @foreach($shared as $slot => $skills)
            @if($slot === 'E' && $weaponSkill)
                <x-skill-group key="E" :title="__('ui.skills.groups.E')">
                    <x-skill :skill="$weaponSkill" :media="$preferredMedia" open />
                </x-skill-group>
            @elseif($skills->isNotEmpty())
                <x-skill-group :key="$slot === 'P' ? null : $slot" :title="__('ui.skills.groups.'.$slot)">
                    @foreach($skills as $skill)<x-skill :skill="$skill" />@endforeach
                </x-skill-group>
            @endif
        @endforeach
    @endif
</section>

@if($related->isNotEmpty())
<section class="stack">
    <h2>{{ __('ui.weapons.related') }}</h2>
    <div class="inventory">
        @foreach($related as $item)
            <x-slot-item :name="$item->display_name" :url="route('weapons.show', $item->slug)" :icon="$item->icon ?: $item->image" />
        @endforeach
    </div>
</section>
@endif
@endsection

@extends('layouts.app')
@php
    $title = $item->display_name;
    $label = \App\Models\ArmorItem::class;
@endphp

@section('content')
<header class="item-head">
    @if($item->icon || $item->image)
        <div class="item-head__art"><img src="{{ $item->icon ?: $item->image }}" alt="" onerror="this.parentNode.hidden = true"></div>
    @endif
    <div>
        <p><a href="{{ route('armor.index') }}">{{ __('ui.armor.title') }}</a> / <a href="{{ route('armor.index', ['material' => $item->material, 'slot' => $item->slot]) }}">{{ $label::pieceLabel($item->material, $item->slot) }}</a></p>
        <h1>{{ $item->display_name }}</h1>
        <p class="muted">{{ $label::materialLabel($item->material) }}, {{ \Illuminate\Support\Str::lower($label::slotLabel($item->slot)) }}</p>
        <p class="prose">{{ $item->display_description ?: __('ui.armor.description_missing') }}</p>
        @if($item->author_notes && ! str_starts_with($item->author_notes, 'OpenAlbion identifier'))<p class="prose">{{ __('ui.armor.author_notes') }}: {{ $item->author_notes }}</p>@endif
    </div>
</header>

<section class="stack">
    <h2>{{ __('ui.weapons.skills') }}</h2>
    @if($item->armorSkills->isEmpty())
        <p class="muted">{{ __('ui.weapons.no_skills') }}</p>
    @else
        <div>
            @foreach($item->armorSkills->sortBy('id')->values() as $skill)
                @php($media = $skill->media->firstWhere('type', 'gif') ?? $skill->media->firstWhere('type', 'image') ?? $skill->media->first())
                <x-skill :key="$loop->iteration" :name="$skill->name" :description="$skill->description" :notes="$skill->author_notes" :media="$media" />
            @endforeach
        </div>
    @endif
</section>
@endsection

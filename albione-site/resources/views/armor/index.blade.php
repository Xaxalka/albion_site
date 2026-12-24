@extends('layouts.app')
@php
    $title = __('ui.armor.title');
    $label = \App\Models\ArmorItem::class;
@endphp

@section('content')
<header class="page-head"><h1>{{ __('ui.armor.title') }}</h1></header>

<div class="filters">
    <nav class="filter" aria-label="{{ __('ui.armor.material') }}">
        <span class="filter__name">{{ __('ui.armor.material') }}</span>
        <a href="{{ route('armor.index', array_filter(['slot' => $selectedSlot])) }}" @unless($selectedMaterial) aria-current="true" @endunless>{{ __('ui.armor.all') }}</a>
        @foreach($label::MATERIALS as $material)
            <a href="{{ route('armor.index', array_filter(['material' => $material, 'slot' => $selectedSlot])) }}" @if($selectedMaterial === $material) aria-current="true" @endif>{{ $label::materialLabel($material) }}</a>
        @endforeach
    </nav>
    <nav class="filter" aria-label="{{ __('ui.armor.slot') }}">
        <span class="filter__name">{{ __('ui.armor.slot') }}</span>
        <a href="{{ route('armor.index', array_filter(['material' => $selectedMaterial])) }}" @unless($selectedSlot) aria-current="true" @endunless>{{ __('ui.armor.all') }}</a>
        @foreach(['head', 'chest', 'feet'] as $slot)
            <a href="{{ route('armor.index', array_filter(['material' => $selectedMaterial, 'slot' => $slot])) }}" @if($selectedSlot === $slot) aria-current="true" @endif>{{ $label::slotLabel($slot) }}</a>
        @endforeach
    </nav>
</div>

@if($items->isEmpty())
    <p class="muted">{{ __('ui.armor.empty_category') }}</p>
@else
<div>
    @foreach($materialsToShow as $material)
        @foreach(['head', 'chest', 'feet'] as $slot)
            @php($pieces = $itemsByMaterialSlot[$material][$slot] ?? collect())
            @continue($pieces->isEmpty())
            <section class="rack">
                <div>
                    <h2>{{ $label::pieceLabel($material, $slot) }}</h2>
                    <p class="muted">{{ $label::materialLabel($material) }}</p>
                </div>
                <div class="inventory">
                    @foreach($pieces as $item)
                        <x-slot-item :name="$item->display_name" :url="route('armor.show', $item->slug)" :icon="$item->icon ?: $item->image" />
                    @endforeach
                </div>
            </section>
        @endforeach
    @endforeach
</div>
@endif
@endsection

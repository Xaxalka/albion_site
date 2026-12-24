@extends('layouts.app')
@php
    $title = $build->exists ? __('ui.builds.edit') : __('ui.builds.create');
    $options = fn ($items) => ['' => __('ui.builds.empty_slot')] + $items->sortBy('display_name')->pluck('display_name', 'id')->all();
    $labels = fn (array $values, string $key) => collect($values)->mapWithKeys(fn ($v) => [$v => __("ui.builds.$key.$v")]);
@endphp

@section('content')
<header class="page-head">
    <p><a href="{{ route('builds.index') }}">{{ __('ui.builds.title') }}</a></p>
    <h1>{{ $title }}</h1>
</header>

<form class="form" method="POST" action="{{ $build->exists ? route('builds.update', $build) : route('builds.store') }}">
    @csrf
    @if($build->exists) @method('PUT') @endif
    <x-field name="name" :label="__('ui.builds.fields.name')" :value="$build->name" maxlength="100" required />
    <div class="form__pair">
        <x-field name="mode" :label="__('ui.builds.fields.mode')" :value="$build->mode" :options="$labels(\App\Models\Build::MODES, 'modes')" required />
        <x-field name="party" :label="__('ui.builds.fields.party')" :value="$build->party" :options="$labels(\App\Models\Build::PARTIES, 'parties')" required />
        <x-field name="weapon_id" :label="__('ui.builds.slots.weapon')" :value="$build->weapon_id" :options="$options($weapons)" required />
        @foreach(['head', 'chest', 'feet'] as $slot)
            <x-field :name="$slot.'_id'" :label="__('ui.builds.slots.'.$slot)" :value="$build->{$slot.'_id'}" :options="$options($armor->get($slot, collect()))" />
        @endforeach
    </div>
    <x-field name="description" type="textarea" rows="6" maxlength="3000" :label="__('ui.builds.how_to_play')" :value="$build->description" />
    <div class="actions">
        <button type="submit">{{ __('ui.builds.save') }}</button>
        <a href="{{ $build->exists ? route('builds.show', $build) : route('builds.index') }}">{{ __('ui.builds.cancel') }}</a>
    </div>
</form>
@endsection

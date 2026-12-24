@extends('layouts.app')
@php
    $title = $build->exists ? __('ui.builds.edit') : __('ui.builds.create');
    $selects = [
        'weapon' => $weapons,
        'head' => $armor->get('head', collect()),
        'chest' => $armor->get('chest', collect()),
        'feet' => $armor->get('feet', collect()),
    ];
@endphp

@section('content')
<div class="section-header">
    <div class="eyebrow">{{ __('ui.builds.title') }}</div>
    <h1>{{ $title }}</h1>
</div>

<section class="panel">
    <form method="POST" action="{{ $build->exists ? route('builds.update', $build) : route('builds.store') }}">
        @csrf
        @if($build->exists) @method('PUT') @endif

        <div>
            <label for="name">{{ __('ui.builds.fields.name') }}</label>
            <input id="name" name="name" value="{{ old('name', $build->name) }}" maxlength="100" required>
            @error('name')<p style="color:#fca5a5;">{{ $message }}</p>@enderror
        </div>

        <div class="card-grid">
            @foreach(['mode' => [\App\Models\Build::MODES, 'modes'], 'party' => [\App\Models\Build::PARTIES, 'parties']] as $field => [$options, $labels])
                <div>
                    <label for="{{ $field }}">{{ __('ui.builds.fields.'.$field) }}</label>
                    <select id="{{ $field }}" name="{{ $field }}" required>
                        @foreach($options as $option)
                            <option value="{{ $option }}" @selected(old($field, $build->$field) === $option)>{{ __("ui.builds.$labels.$option") }}</option>
                        @endforeach
                    </select>
                    @error($field)<p style="color:#fca5a5;">{{ $message }}</p>@enderror
                </div>
            @endforeach

            @foreach($selects as $slot => $items)
                @php($field = $slot.'_id')
                <div>
                    <label for="{{ $field }}">{{ __('ui.builds.slots.'.$slot) }}</label>
                    <select id="{{ $field }}" name="{{ $field }}" @required($slot === 'weapon')>
                        <option value="">{{ __('ui.builds.empty_slot') }}</option>
                        @foreach($items->sortBy('display_name') as $item)
                            <option value="{{ $item->id }}" @selected((string) old($field, $build->$field) === (string) $item->id)>{{ $item->display_name }}</option>
                        @endforeach
                    </select>
                    @error($field)<p style="color:#fca5a5;">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>

        <div>
            <label for="description">{{ __('ui.builds.fields.description') }}</label>
            <textarea id="description" name="description" rows="6" maxlength="3000">{{ old('description', $build->description) }}</textarea>
            @error('description')<p style="color:#fca5a5;">{{ $message }}</p>@enderror
        </div>

        <div class="tags">
            <button type="submit">{{ __('ui.builds.save') }}</button>
            <a class="btn" href="{{ $build->exists ? route('builds.show', $build) : route('builds.index') }}">{{ __('ui.builds.cancel') }}</a>
        </div>
    </form>
</section>
@endsection

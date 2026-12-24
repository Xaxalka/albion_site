@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'options' => null, 'rows' => 4])
@php($describe = trim(($hint ? $name.'-hint ' : '').($errors->has($name) ? $name.'-error' : '')))
<div>
    <label for="{{ $name }}">{{ $label }}</label>
    @if($options !== null)
        <select id="{{ $name }}" name="{{ $name }}" {{ $attributes }} @if($describe) aria-describedby="{{ $describe }}" @endif>
            @foreach($options as $key => $text)
                <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes }} @if($describe) aria-describedby="{{ $describe }}" @endif>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @unless(in_array($type, ['password', 'file'], true)) value="{{ old($name, $value) }}" @endunless {{ $attributes }} @if($describe) aria-describedby="{{ $describe }}" @endif>
    @endif
    @if($hint)<p class="hint" id="{{ $name }}-hint">{{ $hint }}</p>@endif
    @error($name)<p class="error" id="{{ $name }}-error">{{ $message }}</p>@enderror
</div>

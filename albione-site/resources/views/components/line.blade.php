@props(['name', 'url', 'icon' => null, 'note' => null])
<a href="{{ $url }}">
    <span class="slot__art" data-letter="{{ \Illuminate\Support\Str::substr($name, 0, 1) }}">@if($icon)<img src="{{ $icon }}" alt="" loading="lazy" onerror="this.hidden = true">@endif</span>
    <span><span>{{ $name }}</span>@if($note)<small>{{ $note }}</small>@endif</span>
</a>

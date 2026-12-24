@props(['name', 'url' => null, 'icon' => null, 'note' => null])
@if($url)
<a class="slot" href="{{ $url }}">
@else
<div class="slot slot--empty">
@endif
    <span class="slot__art" data-letter="{{ $url ? \Illuminate\Support\Str::substr($name, 0, 1) : '' }}">@if($icon)<img src="{{ $icon }}" alt="" loading="lazy" onerror="this.hidden = true">@endif</span>
    <span>{{ $name }}@if($note)<small>{{ $note }}</small>@endif</span>
@if($url)
</a>
@else
</div>
@endif

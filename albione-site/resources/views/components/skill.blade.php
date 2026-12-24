@props(['name', 'key' => null, 'description' => null, 'icon' => null, 'media' => null, 'notes' => null])
<article class="skill">
    <span class="skill__key">{{ $key }}</span>
    <div>
        <h3>{{ $name }}</h3>
        <p class="prose muted">{{ $description ?: __('ui.weapons.description_missing') }}</p>
        @if($notes)<p class="prose">{{ __('ui.weapons.author_notes') }}: {{ $notes }}</p>@endif
    </div>
    @if($media)
        <div class="skill__media"><x-media :media="$media" :name="$name" /></div>
    @elseif($icon)
        <div class="skill__media"><img src="{{ $icon }}" alt="" loading="lazy" onerror="this.hidden = true"></div>
    @endif
</article>

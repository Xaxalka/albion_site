@props(['scene', 'name', 'wiki' => null, 'own' => null])
@php($wiki = $own ? null : $wiki)
<figure class="scene @if($own) has-gif @endif" data-scene="{{ json_encode($scene) }}" data-play="{{ __('ui.scene.play', ['name' => $name]) }}" data-pause="{{ __('ui.scene.pause', ['name' => $name]) }}" @if($wiki) data-gifs="{{ json_encode(\App\Support\WikiPreview::candidates($wiki)) }}" data-name="{{ $name }}" @endif>
    @if($own && $own['video'])
        <video class="scene__gif" src="{{ $own['url'] }}" aria-label="{{ $name }}" autoplay muted loop playsinline controls></video>
    @elseif($own)
        <img class="scene__gif" src="{{ $own['url'] }}" alt="{{ $name }}" loading="lazy">
    @endif
    <button type="button" class="scene__stage" aria-label="{{ __('ui.scene.pause', ['name' => $name]) }}">
        <canvas></canvas>
        <span class="scene__play"><x-icon name="play" /></span>
    </button>
    <figcaption>
        @if($effects = \App\Support\SkillScenes::effects($scene))<span class="scene__effects">{{ implode(', ', $effects) }}</span>@endif
        @if($wiki)
            @php($link = '<a href="'.e(\App\Support\WikiPreview::page($wiki)).'" target="_blank" rel="noopener">Albion Online Wiki</a>')
            <span data-gif-state="loading" hidden>{{ __('ui.scene.gif_loading') }}</span>
            <span data-gif-state="found" hidden>GIF: {!! $link !!}</span>
            <span data-gif-state="missing" hidden>{{ __('ui.scene.gif_missing') }} {!! $link !!}</span>
        @endif
        <span class="scene__note">{{ __('ui.scene.caption') }}@if($scene['more'] ?? false) {{ __('ui.scene.first') }}@endif</span>
    </figcaption>
</figure>
@once
    @push('scripts')<script defer src="{{ asset('js/skill-scene.js') }}?v={{ filemtime(public_path('js/skill-scene.js')) }}"></script>@endpush
@endonce

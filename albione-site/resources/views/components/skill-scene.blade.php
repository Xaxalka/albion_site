@props(['scene', 'name', 'gif' => null])
<figure class="scene" data-scene="{{ json_encode($scene) }}" data-play="{{ __('ui.scene.play', ['name' => $name]) }}" data-pause="{{ __('ui.scene.pause', ['name' => $name]) }}" @if($gif) data-gif="{{ $gif }}" data-name="{{ $name }}" @endif>
    <button type="button" class="scene__stage" aria-label="{{ __('ui.scene.pause', ['name' => $name]) }}">
        <canvas></canvas>
        <span class="scene__play"><x-icon name="play" /></span>
    </button>
    <figcaption>
        @if($effects = \App\Support\SkillScenes::effects($scene))<span class="scene__effects">{{ implode(', ', $effects) }}</span>@endif
        <span class="scene__source" hidden>GIF: <a href="https://wiki.albiononline.com" rel="noopener">Albion Online Wiki</a></span>
        <span class="scene__note">{{ __('ui.scene.caption') }}@if($scene['more'] ?? false) {{ __('ui.scene.first') }}@endif</span>
    </figcaption>
</figure>
@once
    @push('scripts')<script defer src="{{ asset('js/skill-scene.js') }}?v={{ filemtime(public_path('js/skill-scene.js')) }}"></script>@endpush
@endonce

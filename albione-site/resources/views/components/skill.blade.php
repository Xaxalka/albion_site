@props(['skill', 'open' => false, 'badge' => null])
@php
    $media = $skill->relationLoaded('media')
        ? $skill->media->sortBy(fn ($item) => array_search($item->type, ['gif', 'video', 'image'], true))->first()
        : null;
@endphp
<details class="skill" @if($open) open @endif>
    <summary>
        <span class="skill__icon" data-letter="{{ \Illuminate\Support\Str::substr($skill->display_name, 0, 1) }}">@if($skill->icon)<img src="{{ $skill->icon }}" alt="" loading="lazy" onerror="this.hidden = true">@endif</span>
        <span class="skill__title">
            <strong>{{ $skill->display_name }}</strong>
            @if($stats = $skill->castingStats())
                <span class="skill__stats">
                    @foreach($stats as $key => $value)<span>{{ __('ui.skills.'.$key) }} {{ $value }}</span>@endforeach
                </span>
            @endif
        </span>
        @if($badge)<span class="skill__key">{{ $badge }}</span>@endif
        <x-icon name="chevron" />
    </summary>
    <div class="skill__body">
        <p class="prose">{{ $skill->display_description ?: __('ui.weapons.description_missing') }}</p>
        @if($skill->author_notes)<p class="prose muted">{{ __('ui.weapons.author_notes') }}: {{ $skill->author_notes }}</p>@endif
        @if($media)<div class="skill__media"><x-media :media="$media" :name="$skill->display_name" /></div>@endif
        @if($scene = \App\Support\SkillScenes::find($skill->identifier))<x-skill-scene :scene="$scene" :name="$skill->display_name" :wiki="$media ? null : $skill->name" :own="$media ? null : \App\Support\OwnPreview::find($skill)" />
        @endif
    </div>
</details>

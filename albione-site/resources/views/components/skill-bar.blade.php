@props(['chosen'])
@php
    $bar = [];
    foreach (\App\Services\BuildSkills::GROUPS as $slot => $groups) {
        foreach (array_filter($groups) as $group => $key) {
            if ($skill = $chosen[$slot][$group] ?? null) {
                $bar[$key] = $skill;
            }
        }
    }
@endphp
@if($bar)
<ul class="skillbar" aria-label="{{ __('ui.builds.skills') }}">
    @foreach($bar as $key => $skill)
        <li title="{{ $key }}: {{ $skill->display_name }}">
            <span class="skill__icon" data-letter="{{ \Illuminate\Support\Str::substr($skill->display_name, 0, 1) }}">@if($skill->icon)<img src="{{ $skill->icon }}" alt="{{ $skill->display_name }}" loading="lazy" onerror="this.hidden = true">@endif</span>
            <span class="skill__key">{{ $key }}</span>
        </li>
    @endforeach
</ul>
@endif

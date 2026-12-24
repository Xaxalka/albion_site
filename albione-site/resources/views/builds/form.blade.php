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
    </div>
    @foreach($groups as $slot => $initial)
        <section class="pick" x-data="skillPicker(@js($slot), @js($initial), @js((object) (old('skills', $build->skills) ?? [])))">
            <div @change="load($event.target.value)">
                @if($slot === 'weapon')
                    <x-field name="weapon_id" :label="__('ui.builds.slots.weapon')" :value="$build->weapon_id" :options="$options($weapons)" required />
                @else
                    <x-field :name="$slot.'_id'" :label="__('ui.builds.slots.'.$slot)" :value="$build->{$slot.'_id'}" :options="$options($armor->get($slot, collect()))" />
                @endif
            </div>
            <template x-for="group in groups" :key="group.name">
                <fieldset class="pick__group">
                    <legend><span class="skill__key" x-show="group.key" x-text="group.key"></span><span x-text="group.title"></span></legend>
                    <div class="pick__options">
                        <template x-if="! group.fixed">
                            <label class="pick__skill"><input type="radio" :name="`skills[${group.name}]`" value="" :checked="! chosen(group)" @change="picks[group.name] = ''"><span class="skill__icon" data-letter="–"></span><span>{{ __('ui.builds.skill_any') }}</span></label>
                        </template>
                        <template x-for="skill in group.skills" :key="skill.value">
                            <label class="pick__skill"><input type="radio" :name="`skills[${group.name}]`" :value="skill.value" :checked="chosen(group) === skill" @change="picks[group.name] = skill.value"><span class="skill__icon" :data-letter="skill.name[0]"><img :src="skill.icon" alt="" x-show="skill.icon" loading="lazy" onerror="this.hidden = true"></span><span x-text="skill.name"></span></label>
                        </template>
                    </div>
                    <template x-if="chosen(group)">
                        <div class="pick__text"><p x-text="chosen(group).stats" x-show="chosen(group).stats"></p><p class="prose" x-text="chosen(group).text"></p></div>
                    </template>
                </fieldset>
            </template>
            <p class="hint" role="status" x-show="message" x-text="message" x-cloak></p>
        </section>
    @endforeach
    <x-field name="description" type="textarea" rows="6" maxlength="3000" :label="__('ui.builds.how_to_play')" :value="$build->description" />
    <div class="actions">
        <button type="submit">{{ __('ui.builds.save') }}</button>
        <a href="{{ $build->exists ? route('builds.show', $build) : route('builds.index') }}">{{ __('ui.builds.cancel') }}</a>
    </div>
</form>

<script>
document.addEventListener('alpine:init', () => {
    const texts = @js(['pick' => __('ui.builds.skill_pick_item'), 'none' => __('ui.builds.skill_none'), 'loading' => __('ui.builds.skill_loading'), 'error' => __('ui.builds.skill_error')]);
    const address = @js(url('/builds/skills'));

    Alpine.data('skillPicker', (slot, groups, picks) => ({
        groups,
        picks,
        message: groups.length ? '' : texts.pick,
        turn: 0,

        chosen(group) {
            return group.skills.find((skill) => skill.value === this.picks[group.name]) ?? (group.fixed ? group.skills[0] : undefined);
        },

        async load(id) {
            const turn = ++this.turn;
            if (!id) {
                this.groups = [];
                this.message = texts.pick;
                return;
            }

            this.message = texts.loading;
            let groups = null;
            try {
                const response = await fetch(`${address}/${slot}/${id}`, { headers: { Accept: 'application/json' } });
                if (response.ok) groups = await response.json();
            } catch {}

            // Another item may have been picked while this one was loading
            if (turn !== this.turn) return;
            this.groups = groups ?? [];
            this.message = groups === null ? texts.error : groups.length ? '' : texts.none;
        },
    }));
});
</script>
@endsection

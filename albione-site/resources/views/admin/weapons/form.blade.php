<form class="form" method="POST" action="{{ $weapon->exists ? route('admin.weapons.update', $weapon->id) : route('admin.weapons.store') }}">
    @csrf
    @if($weapon->exists) @method('PUT') @endif
    <div class="form__pair">
        <x-field name="name" label="Название (англ.)" :value="$weapon->name" maxlength="255" required />
        <x-field name="name_ru" label="Название (рус.)" :value="$weapon->name_ru" maxlength="255" />
        <x-field name="weapon_line_id" label="Ветка" :value="$weapon->weapon_line_id" :options="$weaponLines->sortBy('display_name')->pluck('display_name', 'id')" required />
    </div>
    <x-field name="slug" label="Адрес страницы" hint="Латиницей. Если оставить пустым, получится из названия." :value="$weapon->slug" maxlength="255" />
    <x-field name="description" type="textarea" label="Описание (англ.)" :value="$weapon->description" />
    <x-field name="description_ru" type="textarea" label="Описание (рус.)" :value="$weapon->description_ru" />
    <x-field name="author_notes" type="textarea" rows="3" label="Заметки автора" :value="$weapon->author_notes" />
    <x-field name="icon" label="Ссылка на иконку" hint="Показывается в каталоге и билдах." :value="$weapon->icon" maxlength="255" />
    @if($weapon->icon)<img class="preview" src="{{ $weapon->icon }}" alt="Текущая иконка">@endif
    <x-field name="image" label="Ссылка на картинку" hint="Нужна, только если нет иконки." :value="$weapon->image" maxlength="255" />
    <x-admin.save :cancel="route('admin.weapons.index')" />
</form>

@if($weapon->exists)
<section class="stack">
    <h2>Навыки</h2>
    <ul class="rows">
        <li>
            <span class="skill__key">E</span>
            <div class="rows__main"><strong>{{ $weapon->weaponSkill?->display_name ?? 'Не заполнен' }}</strong><div class="muted">Свой навык этого оружия</div></div>
            <a href="{{ route('admin.weapon-skills.edit', $weapon->id) }}">{{ $weapon->weaponSkill ? 'Изменить' : 'Заполнить' }}</a>
        </li>
    </ul>
    @if($weapon->weaponLine)
        <p>Навыки Q и W общие для ветки: <a href="{{ route('admin.weapon-lines.edit', $weapon->weaponLine->id) }}">{{ $weapon->weaponLine->display_name }}</a></p>
    @endif
</section>
@endif

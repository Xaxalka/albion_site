<form class="form" method="POST" action="{{ $skill->exists ? route('admin.line-skills.update', $skill->id) : route('admin.line-skills.store', $line->id) }}">
    @csrf
    @if($skill->exists) @method('PUT') @endif
    <div class="form__pair">
        <x-field name="name" label="Название (англ.)" :value="$skill->is_placeholder && $skill->name === 'None' ? '' : $skill->name" maxlength="255" required />
        <x-field name="name_ru" label="Название (рус.)" :value="$skill->name_ru" maxlength="255" />
        <x-field name="slot" label="Клавиша" :value="$skill->slot" :options="['Q' => 'Q', 'W' => 'W', 'E' => 'E', 'P' => 'Пассивный']" required />
    </div>
    <x-field name="description" type="textarea" label="Описание (англ.)" :value="$skill->description" />
    <x-field name="description_ru" type="textarea" label="Описание (рус.)" :value="$skill->description_ru" />
    <x-field name="icon" label="Ссылка на картинку или GIF" :value="$skill->icon" maxlength="255" />
    <x-field name="sort" type="number" label="Порядок" hint="Меньше число — выше в списке." :value="$skill->sort ?? 0" />
    <x-admin.save :cancel="route('admin.weapon-lines.edit', $line->id)" />
</form>

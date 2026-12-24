<form class="form" method="POST" action="{{ $skill->exists ? route('admin.armor-skills.update', $skill->id) : route('admin.armor-skills.store', $armor->id) }}">
    @csrf
    @if($skill->exists) @method('PUT') @endif
    <x-field name="name" label="Название (англ.)" :value="$skill->name" maxlength="255" required />
    <x-field name="name_ru" label="Название (рус.)" :value="$skill->name_ru" maxlength="255" />
    <x-field name="description" type="textarea" label="Описание (англ.)" :value="$skill->description" />
    <x-field name="description_ru" type="textarea" label="Описание (рус.)" :value="$skill->description_ru" />
    <x-field name="author_notes" type="textarea" rows="3" label="Заметки автора" :value="$skill->author_notes" />
    @unless($skill->exists)<p class="hint">Картинку, GIF или видео можно добавить после сохранения.</p>@endunless
    <x-admin.save :cancel="route('admin.armor-items.edit', $armor->id)" />
</form>

<form class="form" method="POST" action="{{ $line->exists ? route('admin.weapon-lines.update', $line->id) : route('admin.weapon-lines.store') }}">
    @csrf
    @if($line->exists) @method('PUT') @endif
    <x-field name="name" label="Название (англ.)" :value="$line->name" maxlength="255" required />
    <x-field name="name_ru" label="Название (рус.)" :value="$line->name_ru" maxlength="255" />
    <x-field name="slug" label="Адрес страницы" hint="Латиницей. Если оставить пустым, получится из названия." :value="$line->slug" maxlength="255" />
    <x-field name="description" type="textarea" label="Описание (англ.)" :value="$line->description" />
    <x-field name="description_ru" type="textarea" label="Описание (рус.)" :value="$line->description_ru" />
    <x-admin.save :cancel="route('admin.weapon-lines.index')" />
</form>

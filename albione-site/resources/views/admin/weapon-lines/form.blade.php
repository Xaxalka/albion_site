<form class="form" method="POST" action="{{ $line->exists ? route('admin.weapon-lines.update', $line->id) : route('admin.weapon-lines.store') }}">
    @csrf
    @if($line->exists) @method('PUT') @endif
    <x-field name="name" label="Название" :value="$line->name" maxlength="255" required />
    <x-field name="slug" label="Адрес страницы" hint="Латиницей. Если оставить пустым, получится из названия." :value="$line->slug" maxlength="255" />
    <x-field name="description" type="textarea" label="Описание" :value="$line->description" />
    <x-admin.save :cancel="route('admin.weapon-lines.index')" />
</form>

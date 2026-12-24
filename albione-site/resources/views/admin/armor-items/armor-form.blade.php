@extends('layouts.admin')
@php
    $item = $item ?? new \App\Models\ArmorItem;
    $title = $item->exists ? $item->name : 'Новая броня';
    $labels = fn (array $values, string $method) => collect($values)->mapWithKeys(fn ($v) => [$v => \App\Models\ArmorItem::$method($v)]);
@endphp

@section('content')
<x-admin.head :title="$title" :back="route('admin.armor-items.index')" back-label="Броня" :public="$item->exists ? route('armor.show', $item->slug) : null" />
<form class="form" method="POST" action="{{ $item->exists ? route('admin.armor-items.update', $item->id) : route('admin.armor-items.store') }}">
    @csrf
    @if($item->exists) @method('PUT') @endif
    <x-field name="name" label="Название (англ.)" :value="$item->name" maxlength="255" required />
    <x-field name="name_ru" label="Название (рус.)" :value="$item->name_ru" maxlength="255" />
    <div class="form__pair">
        <x-field name="material" label="Материал" :value="$item->material" :options="$labels(\App\Models\ArmorItem::MATERIALS, 'materialLabel')" required />
        <x-field name="slot" label="Слот" :value="$item->slot" :options="$labels(\App\Models\ArmorItem::SLOTS, 'slotLabel')" required />
    </div>
    <x-field name="slug" label="Адрес страницы" hint="Латиницей. Если оставить пустым, получится из названия." :value="$item->slug" maxlength="255" />
    <x-field name="description" type="textarea" label="Описание (англ.)" :value="$item->description" />
    <x-field name="description_ru" type="textarea" label="Описание (рус.)" :value="$item->description_ru" />
    <x-field name="author_notes" type="textarea" rows="3" label="Заметки автора" :value="$item->author_notes" />
    <x-field name="icon" label="Ссылка на иконку" hint="Показывается в каталоге и билдах." :value="$item->icon" maxlength="255" />
    @if($item->icon)<img class="preview" src="{{ $item->icon }}" alt="Текущая иконка">@endif
    <x-field name="image" label="Ссылка на картинку" hint="Нужна, только если нет иконки." :value="$item->image" maxlength="255" />
    <x-admin.save :cancel="route('admin.armor-items.index')" />
</form>

@if($item->exists)
<section class="stack">
    <div class="section-row"><h2>Навыки</h2><a class="btn btn--quiet" href="{{ route('admin.armor-skills.create', $item->id) }}">Добавить навык</a></div>
    <ul class="rows">
        @forelse($item->armorSkills as $skill)
            <li>
                <div class="rows__main"><strong>{{ $skill->display_name }}</strong><p class="muted">{{ \Illuminate\Support\Str::limit($skill->display_description, 160) }}</p></div>
                <x-admin.row-actions :name="$skill->name" :edit="route('admin.armor-skills.edit', $skill->id)" :destroy="route('admin.armor-skills.destroy', $skill->id)" />
            </li>
        @empty
            <li class="muted">Навыков пока нет.</li>
        @endforelse
    </ul>
</section>
@endif
@endsection

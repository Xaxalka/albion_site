@extends('layouts.admin')
@php($title = 'Навык E')

@section('content')
<x-admin.head title="Навык E" :back="route('admin.weapons.edit', $weapon->id)" :back-label="$weapon->name" />
<form class="form" method="POST" action="{{ route('admin.weapon-skills.update', $weapon->id) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <x-field name="name" label="Название (англ.)" :value="$skill->name" maxlength="255" required />
    <x-field name="name_ru" label="Название (рус.)" :value="$skill->name_ru" maxlength="255" />
    <x-field name="description" type="textarea" label="Описание (англ.)" :value="$skill->description" />
    <x-field name="description_ru" type="textarea" label="Описание (рус.)" :value="$skill->description_ru" />
    <x-field name="author_notes" type="textarea" rows="3" label="Заметки автора" :value="$skill->author_notes" />
    @unless($skill->exists)
        <x-field name="media_upload" type="file" label="Картинка или GIF" hint="PNG, JPG или GIF до 5 МБ." accept=".png,.jpg,.jpeg,.gif" />
        <x-field name="media_url" type="url" label="Или ссылка" hint="YouTube, Giphy или прямая ссылка на картинку." />
    @endunless
    <x-admin.save :cancel="route('admin.weapons.edit', $weapon->id)" />
</form>
@if($skill->exists)
    <x-media-manager :skillable="$skill" skillable-type="weapon-skill" />
@endif
@endsection

@extends('layouts.admin')
@php($title = $line->name)

@section('content')
<x-admin.head :title="$title" :back="route('admin.weapon-lines.index')" back-label="Ветки оружия" :public="route('weapon-lines.show', $line->slug)" />
@include('admin.weapon-lines.form')

<section class="stack">
    <div class="section-row"><h2>Навыки ветки</h2><a class="btn btn--quiet" href="{{ route('admin.line-skills.create', $line->id) }}">Добавить навык</a></div>
    <ul class="rows">
        @forelse($skills as $skill)
            <li>
                <span class="skill__key">{{ $skill->slot }}</span>
                <div class="rows__main">
                    <strong>{{ $skill->is_placeholder && $skill->name === 'None' ? 'Не заполнен' : $skill->display_name }}</strong>
                    <p class="muted">{{ \Illuminate\Support\Str::limit($skill->display_description, 160) }}</p>
                </div>
                <a href="{{ route('admin.line-skills.edit', $skill->id) }}">Изменить<span class="visually-hidden"> {{ $skill->name }}</span></a>
            </li>
        @empty
            <li class="muted">Навыков пока нет.</li>
        @endforelse
    </ul>
</section>
@endsection

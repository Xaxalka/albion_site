@extends('layouts.admin')
@php($title = 'Новая ветка')

@section('content')
<x-admin.head :title="$title" :back="route('admin.weapon-lines.index')" back-label="Ветки оружия" />
@include('admin.weapon-lines.form', ['line' => new \App\Models\WeaponLine])
@endsection

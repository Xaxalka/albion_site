@extends('layouts.admin')
@php($title = 'Новый навык')

@section('content')
<x-admin.head :title="$title" :back="route('admin.weapon-lines.edit', $line->id)" :back-label="$line->name" />
@include('admin.line-skills.form', ['skill' => new \App\Models\Skill])
@endsection

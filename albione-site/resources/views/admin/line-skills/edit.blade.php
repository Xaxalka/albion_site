@extends('layouts.admin')
@php($title = 'Навык ветки')

@section('content')
<x-admin.head :title="$title" :back="route('admin.weapon-lines.edit', $line->id)" :back-label="$line->name" />
@include('admin.line-skills.form')
@endsection

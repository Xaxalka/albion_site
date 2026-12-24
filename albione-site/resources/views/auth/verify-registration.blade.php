@extends('layouts.app')
@php($title = __('ui.auth.verify_title'))

@section('content')
<header class="page-head">
    <h1>{{ __('ui.auth.verify_heading') }}</h1>
    <p class="muted">{{ __('ui.auth.verify_intro', ['email' => $email]) }}</p>
</header>
<form class="form form--narrow" method="POST" action="{{ route('register.verify.store') }}">
    @csrf
    <x-field name="code" :label="__('ui.auth.verification_code')" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required />
    <div class="actions"><button type="submit">{{ __('ui.auth.verify_submit') }}</button></div>
</form>
@endsection

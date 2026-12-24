@php
    $currentUser = $currentUser ?? auth()->user();
    $isAdmin = $isAdmin ?? (bool) $currentUser?->isAdmin();
    $currentLocale = app()->getLocale();
    $sections = [
        'weapons' => ['weapons.index', ['weapons.*', 'weapon-lines.*']],
        'armor' => ['armor.index', ['armor.*']],
        'mobs' => ['mobs.index', ['mobs.*']],
        'builds' => ['builds.index', ['builds.*']],
        'activities' => ['activities.index', ['activities.*']],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' | '.__('ui.site.name') : __('ui.site.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
</head>
<body>
<a class="skip-link" href="#main">{{ __('ui.nav.skip') }}</a>
<header class="site-header">
    <div class="wrap">
        <a class="brand" href="{{ route('wiki') }}">{{ __('ui.site.name') }}</a>
        @if($currentUser)
            <nav class="main-nav" aria-label="{{ __('ui.nav.main') }}">
                @foreach($sections as $key => [$route, $patterns])
                    <a href="{{ route($route) }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>{{ __('ui.nav.'.$key) }}</a>
                @endforeach
            </nav>
            @unless(request()->routeIs('wiki', 'search') || request()->is('/'))
                <form class="header-search" method="GET" action="{{ route('search') }}" role="search">
                    <input type="search" name="q" aria-label="{{ __('ui.search.label') }}" placeholder="{{ __('ui.search.short') }}" required>
                    <button type="submit">{{ __('ui.search.submit') }}</button>
                </form>
            @endunless
        @endif
        <div class="header-side">
            @foreach(['ru', 'en'] as $locale)
                <a href="{{ route('locale.switch', ['locale' => $locale]) }}" hreflang="{{ $locale }}" @if($currentLocale === $locale) aria-current="true" @endif>{{ __('ui.locales.'.$locale) }}</a>
            @endforeach
            @if($currentUser)
                @if($isAdmin)
                    <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.*')) aria-current="page" @endif>{{ __('ui.nav.admin') }}</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="link-button" type="submit">{{ __('ui.nav.logout') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}">{{ __('ui.nav.login') }}</a>
                <a href="{{ route('register') }}">{{ __('ui.nav.register') }}</a>
            @endif
        </div>
    </div>
</header>
@yield('subnav')

<main id="main" class="wrap">
    @if(session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif

    @yield('content')
</main>

<footer class="site-footer"><div class="wrap">{{ __('ui.site.footer') }}</div></footer>
<script>
    // A second click must not send the same form again
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || form.method !== 'post') return;
        if (form.dataset.sent) return event.preventDefault();
        form.dataset.sent = '1';
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach((form) => delete form.dataset.sent));
</script>
</body>
</html>

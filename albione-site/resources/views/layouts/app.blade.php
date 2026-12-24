@php
    $currentUser = $currentUser ?? auth()->user();
    $isAdmin = $isAdmin ?? (bool) $currentUser?->isAdmin();
    $currentLocale = app()->getLocale();
    $sections = [
        'home' => ['wiki', request()->routeIs('wiki') || request()->is('/')],
        'weapons' => ['weapons.index', request()->routeIs('weapons.*', 'weapon-lines.*')],
        'armor' => ['armor.index', request()->routeIs('armor.*')],
        'mobs' => ['mobs.index', request()->routeIs('mobs.*')],
        'builds' => ['builds.index', request()->routeIs('builds.*')],
        'activities' => ['activities.index', request()->routeIs('activities.*')],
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
<div class="shell">
    <header class="side" x-data="{ open: false }">
        <div class="side__inner">
            <div class="side__top">
                <a class="brand" href="{{ route('wiki') }}">{{ __('ui.site.name') }}</a>
                <button class="side__menu" type="button" @click="open = ! open" :aria-expanded="open" aria-controls="side-body"><x-icon name="menu" />{{ __('ui.nav.menu') }}</button>
            </div>
            <div class="side__body" id="side-body" :class="open && 'is-open'">
                @if($currentUser)
                    <form class="side__search" method="GET" action="{{ route('search') }}" role="search">
                        <x-icon name="search" />
                        <input type="search" name="q" aria-label="{{ __('ui.search.label') }}" placeholder="{{ __('ui.search.short') }}" required>
                    </form>
                    <nav class="nav" aria-label="{{ __('ui.nav.main') }}">
                        @foreach($sections as $key => [$route, $current])
                            <a href="{{ route($route) }}" @if($current) aria-current="page" @endif><x-icon :name="$key" />{{ __('ui.nav.'.$key) }}</a>
                        @endforeach
                    </nav>
                    @yield('subnav')
                @endif
                <div class="side__foot">
                    <div class="nav">
                        @if($currentUser)
                            @if($isAdmin)
                                <a href="{{ route('admin.dashboard') }}"><x-icon name="admin" />{{ __('ui.nav.admin') }}</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"><x-icon name="logout" />{{ __('ui.nav.logout') }}</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>{{ __('ui.nav.login') }}</a>
                            <a href="{{ route('register') }}" @if(request()->routeIs('register*')) aria-current="page" @endif>{{ __('ui.nav.register') }}</a>
                        @endif
                    </div>
                    <div class="langs">
                        <a href="{{ route('locale.switch', ['locale' => 'ru']) }}" hreflang="ru" lang="ru" @if($currentLocale === 'ru') aria-current="true" @endif>Русский</a>
                        <a href="{{ route('locale.switch', ['locale' => 'en']) }}" hreflang="en" lang="en" @if($currentLocale === 'en') aria-current="true" @endif>English</a>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <div class="page">
        <main id="main">
            @if(session('status'))
                <p class="notice" role="status">{{ session('status') }}</p>
            @endif

            @yield('content')
        </main>
        <footer class="site-footer">{{ __('ui.site.footer') }}</footer>
    </div>
</div>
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
@stack('scripts')
</body>
</html>

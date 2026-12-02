<!DOCTYPE html>
<html lang="pt-BR" data-theme="frost">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2d3340">
    <title>@yield('title', 'Savage Solo') — Savage Worlds + Mythic</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='12' fill='%232d3340'/%3E%3Cpath d='M32 8l6 18 18 6-18 6-6 18-6-18-18-6 18-6z' fill='%238fb4d6'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('sw.theme') || 'frost'; } catch (e) {}</script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body x-data="shell" @keydown.escape="menu = false">
    <header class="topbar">
        <button class="ib" @click="menu = true" title="Menu"><x-icon name="menu" /></button>
        <div class="ttl">
            <a class="brand" href="{{ route('home') }}">SAVAGE SOLO</a>
            @hasSection('subtitle')<span class="bar"></span><span class="sub">@yield('subtitle')</span>@endif
        </div>
        @yield('top')
        @hasSection('drawer')
            <button class="ib" @click="drawer = !drawer" title="Oráculo e dados"><x-icon name="dice" /></button>
        @endif
    </header>

    @yield('body')

    {{-- menu da esquerda --}}
    <div class="menu" x-show="menu" x-cloak>
        <div class="scrim" @click="menu = false"></div>
        <nav class="menu-panel">
            <div class="mhead">
                <h2>Menu</h2>
                <button class="ib sm" @click="menu = false"><x-icon name="x" /></button>
            </div>
            <div class="msec">Navegar</div>
            <a class="mbtn" href="{{ route('home') }}"><x-icon name="home" /> Início: campanhas e personagens</a>
            <a class="mbtn" href="{{ route('guide') }}"><x-icon name="book" /> Guia: regras, tabelas, bestiário</a>
            @yield('menu')
            <div class="msec">Cor de destaque</div>
            <div class="swatches">
                @foreach (['frost' => '#8fb4d6', 'gold' => '#c9a45c', 'ember' => '#e08a4a', 'verdant' => '#8cc07a', 'arcane' => '#b79ae0', 'moss' => '#8fb39d'] as $t => $col)
                    <button class="sw" style="background: {{ $col }}" :class="{ on: theme === '{{ $t }}' }" @click="setTheme('{{ $t }}')" title="{{ $t }}"></button>
                @endforeach
            </div>
            <p class="mfoot">Savage Worlds &copy; Pinnacle Entertainment Group; edição brasileira &copy; RetroPunk. Mythic GME &copy; Word Mill Games. Uso pessoal, sem fins comerciais.</p>
        </nav>
    </div>

    @hasSection('drawer')
        <button class="fab" @click="drawer = !drawer" title="Oráculo e dados"><x-icon name="dice" /></button>
    @endif

    {{-- avisos rápidos --}}
    <div class="toast-stack">
        <template x-for="t in toasts" :key="t.id">
            <div class="toast" x-text="t.msg"></div>
        </template>
    </div>

    <script>
        window.GAME = @json($game ?? new stdClass);
        window.BLANK = @json(\App\Models\Character::blank());
    </script>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
    <script src="{{ asset('vendor/alpine.min.js') }}" defer></script>
</body>
</html>

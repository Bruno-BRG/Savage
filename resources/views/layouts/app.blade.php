<!DOCTYPE html>
<html lang="pt-BR" data-theme="stone">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <title>@yield('title', 'Savage Solo') — Savage Worlds + Mythic</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%230c0a09'/%3E%3Crect x='18' y='18' width='12' height='12' rx='2' fill='%23ffffff'/%3E%3Crect x='34' y='18' width='12' height='12' rx='2' fill='%23ffffff' opacity='.45'/%3E%3Crect x='18' y='34' width='12' height='12' rx='2' fill='%23ffffff' opacity='.45'/%3E%3Crect x='34' y='34' width='12' height='12' rx='2' fill='%23ffffff'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600&family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('sw.theme') || 'stone'; } catch (e) {}</script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body x-data="shell" @keydown.escape="menu = false">
    <header class="topbar">
        <div class="topbar-inner">
            <div class="topbar-left">
                <a class="brand" href="{{ route('home') }}">
                    <svg class="brand-mark" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <rect x="2" y="2" width="7" height="7" rx="1.5" fill="currentColor"/>
                        <rect x="11" y="2" width="7" height="7" rx="1.5" fill="currentColor" opacity=".32"/>
                        <rect x="11" y="11" width="7" height="7" rx="1.5" fill="currentColor"/>
                    </svg>
                    <span>Savage Solo</span>
                </a>
                <nav class="nav-links" aria-label="Navegação principal">
                    <a class="nav-link {{ request()->routeIs('home') ? 'on' : '' }}" href="{{ route('home') }}">Início</a>
                    <a class="nav-link {{ request()->routeIs('guide') ? 'on' : '' }}" href="{{ route('guide') }}">Guia &amp; Regras</a>
                    @hasSection('subtitle')
                        @if (!request()->routeIs('home') && !request()->routeIs('guide'))
                            <span class="nav-sep">/</span>
                            <span class="nav-current">@yield('subtitle')</span>
                        @endif
                    @endif
                </nav>
            </div>
            <div class="topbar-right">
                @yield('top')
                @hasSection('drawer')
                    <button class="btn sm primary" @click="drawer = !drawer" title="Abrir Oráculo e Dados">
                        <x-icon name="dice" /> Oráculo &amp; Dados
                    </button>
                @else
                    <a class="btn sm primary" href="{{ route('home') }}#nova-campanha">
                        Nova campanha <span aria-hidden="true">&rarr;</span>
                    </a>
                @endif
                <button class="ib" @click="menu = true" title="Menu" aria-label="Abrir menu"><x-icon name="menu" /></button>
            </div>
        </div>
    </header>

    @yield('body')

    {{-- menu lateral --}}
    <div class="menu" x-show="menu" x-cloak>
        <div class="scrim" @click="menu = false"></div>
        <nav class="menu-panel">
            <div class="row between" style="padding-bottom: 12px; border-bottom: 1px solid var(--line)">
                <span class="brand" style="font-size: .95rem">Savage Solo</span>
                <button class="ib sm" @click="menu = false" aria-label="Fechar menu"><x-icon name="x" /></button>
            </div>
            <div class="msec">Navegar</div>
            <a class="mbtn" href="{{ route('home') }}"><x-icon name="home" /> Início: campanhas e personagens</a>
            <a class="mbtn" href="{{ route('guide') }}"><x-icon name="book" /> Guia: regras, tabelas e bestiário</a>
            @yield('menu')
            <div class="msec">Cor de destaque</div>
            <div class="swatches">
                @foreach (['stone' => '#0c0a09', 'ember' => '#c25e1a', 'gold' => '#a17a2b', 'blood' => '#be3834', 'frost' => '#2563eb', 'verdant' => '#15803d', 'arcane' => '#6d28d9'] as $t => $col)
                    <button class="sw" style="background: {{ $col }}" :class="{ on: theme === '{{ $t }}' }" @click="setTheme('{{ $t }}')" title="{{ $t }}"></button>
                @endforeach
            </div>
            <p class="small dim" style="margin-top: 20px; line-height: 1.5">Savage Worlds &copy; Pinnacle Entertainment Group; edição brasileira &copy; RetroPunk. Mythic GME &copy; Word Mill Games. Projeto de uso pessoal, sem fins comerciais.</p>
        </nav>
    </div>

    @hasSection('drawer')
        <button class="fab" @click="drawer = !drawer" title="Oráculo e dados" aria-label="Oráculo e dados"><x-icon name="dice" /></button>
    @endif

    {{-- avisos rápidos --}}
    <div class="toast-stack">
        <template x-for="t in toasts" :key="t.id">
            <div class="toast-pill" x-text="t.msg"></div>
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

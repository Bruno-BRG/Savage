<!DOCTYPE html>
<html lang="pt-BR" data-theme="ember">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1f2530">
    <title>@yield('title', 'Savage Solo') — Savage Worlds + Mythic</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='12' fill='%231f2530'/%3E%3Cpath d='M32 8l7 16 17 2-13 11 4 17-15-9-15 9 4-17L8 26l17-2z' fill='%23e08a4a'/%3E%3C/svg%3E">
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('sw.theme') || 'ember'; } catch (e) {}</script>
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
            <div class="row between"><h2>Menu</h2><button class="ib" @click="menu = false"><x-icon name="x" /></button></div>
            <div class="msec">Navegar</div>
            <a class="mbtn" href="{{ route('home') }}"><x-icon name="home" /> Início: campanhas e personagens</a>
            <a class="mbtn" href="{{ route('guide') }}"><x-icon name="book" /> Guia: regras, tabelas, bestiário</a>
            @yield('menu')
            <div class="msec">Cor de destaque</div>
            <div class="swatches">
                @foreach (['ember' => '#e08a4a', 'gold' => '#c9a45c', 'blood' => '#d9534f', 'frost' => '#7fb7e6', 'verdant' => '#8cc07a', 'arcane' => '#b79ae0'] as $t => $col)
                    <button class="sw" style="background: {{ $col }}" :class="{ on: theme === '{{ $t }}' }" @click="setTheme('{{ $t }}')" title="{{ $t }}"></button>
                @endforeach
            </div>
            <p class="small dim" style="margin-top: 18px">Savage Worlds © Pinnacle Entertainment Group; edição brasileira © RetroPunk. Mythic GME © Word Mill Games. Uso pessoal, sem fins comerciais. As listas do oráculo deste site são próprias.</p>
        </nav>
    </div>

    @hasSection('drawer')
        <button class="fab" @click="drawer = !drawer" title="Oráculo e dados"><x-icon name="dice" /></button>
    @endif

    {{-- avisos rápidos --}}
    <div style="position: fixed; left: 50%; bottom: 18px; transform: translateX(-50%); z-index: 300; display: grid; gap: 6px; pointer-events: none">
        <template x-for="t in toasts" :key="t.id">
            <div class="result-big" style="background: #262d3a; box-shadow: 0 10px 30px #000" x-text="t.msg"></div>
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

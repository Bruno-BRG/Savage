@extends('layouts.app')
@section('title', 'Início')
@section('subtitle', 'Savage Worlds + Mythic')

@section('body')
<main class="page">
    @if (session('status'))<div class="flash-msg">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="errors">{{ $errors->first() }}</div>@endif

    <div class="system-card">
        <div class="system-card-h">
            <div class="system-sigil"><x-icon name="dice" /></div>
            <div class="system-card-t">
                <span class="system-kicker">Savage Worlds (SWADE) · Mythic GME 2e</span>
                <h3>Mesa Solo <b>Savage Worlds</b></h3>
            </div>
            <a class="btn sm ghost" href="{{ route('guide') }}"><x-icon name="book" /> Guia</a>
        </div>
        <p class="system-card-d">Crie o herói com contagem automática de pontos, abra uma campanha, pergunte ao Destino e role os dados direto da ficha. Tudo fica salvo no servidor.</p>
        <div class="system-card-tags">
            <span>{{ $campaigns->count() }} {{ $campaigns->count() === 1 ? 'campanha' : 'campanhas' }}</span>
            <span>{{ $characters->count() }} {{ $characters->count() === 1 ? 'herói' : 'heróis' }}</span>
            <span>Baralho de Ação</span>
            <span>Oráculo Mythic</span>
            <span>Export JSON &amp; MD</span>
        </div>
    </div>

    <div class="g2">
        <section class="card">
            <div class="card-h"><h3>Campanhas</h3><span class="pill">{{ $campaigns->count() }}</span></div>
            <div class="stack">
                @forelse ($campaigns as $c)
                    <a class="tile" href="{{ route('campaigns.show', $c) }}">
                        <span class="tn">{{ $c->name }}</span>
                        <span class="small muted">{{ $c->setting ?: 'Sem cenário' }} · Cena {{ $c->scene }} · Caos {{ $c->chaos_factor }}</span>
                        <span class="small dim">{{ $c->characters_count }} herói(s) · {{ $c->journal_count }} entradas · {{ $c->updated_at->diffForHumans() }}</span>
                    </a>
                @empty
                    <p class="empty">Nenhuma campanha ainda.</p>
                @endforelse
            </div>
            <h4>Nova campanha</h4>
            <form method="post" action="{{ route('campaigns.store') }}" class="stack">
                @csrf
                <input type="text" name="name" placeholder="Nome da campanha" required maxlength="120">
                <input type="text" name="setting" placeholder="Cenário ou gênero (fantasia, pulp, faroeste...)" maxlength="120">
                @if ($characters->whereNull('campaign_id')->count())
                    <select name="character_id">
                        <option value="">Herói: escolher depois</option>
                        @foreach ($characters->whereNull('campaign_id') as $ch)
                            <option value="{{ $ch->id }}">{{ $ch->name }}</option>
                        @endforeach
                    </select>
                @endif
                <button class="btn primary"><x-icon name="plus" /> Criar campanha</button>
            </form>
            <form method="post" action="{{ route('campaigns.import') }}" enctype="multipart/form-data" class="row wrap" style="margin-top: 10px">
                @csrf
                <input type="file" name="file" accept=".json,application/json" class="grow small" required>
                <button class="btn sm ghost"><x-icon name="upload" /> Importar</button>
            </form>
        </section>

        <section class="card">
            <div class="card-h"><h3>Personagens</h3><span class="pill">{{ $characters->count() }}</span></div>
            <div class="stack">
                @forelse ($characters as $ch)
                    <a class="tile" href="{{ route('characters.show', $ch) }}">
                        <span class="tn">{{ $ch->name }}</span>
                        <span class="small muted">{{ $ch->data['race'] ?? '' }}{{ !empty($ch->data['concept']) ? ' · '.$ch->data['concept'] : '' }}</span>
                        <span class="small dim">{{ $ch->campaign ? 'Em: '.$ch->campaign->name : 'Sem campanha' }} · {{ count($ch->data['advances'] ?? []) }} Progressos</span>
                    </a>
                @empty
                    <p class="empty">Nenhum personagem ainda.</p>
                @endforelse
            </div>
            <h4>Novo personagem</h4>
            <form method="post" action="{{ route('characters.store') }}" class="row">
                @csrf
                <input type="text" name="name" placeholder="Nome do herói" maxlength="120" class="grow">
                <button class="btn primary"><x-icon name="plus" /> Criar</button>
            </form>
            <form method="post" action="{{ route('characters.import') }}" enctype="multipart/form-data" class="row wrap" style="margin-top: 10px">
                @csrf
                <input type="file" name="file" accept=".json,application/json" class="grow small" required>
                <button class="btn sm ghost"><x-icon name="upload" /> Importar ficha</button>
            </form>
        </section>
    </div>

    <section class="card">
        <div class="card-h"><h3>Como jogar solo</h3><a class="btn sm ghost" href="{{ route('guide') }}#mythic"><x-icon name="book" /> Guia do oráculo</a></div>
        <ol class="csteps">
            <li class="cstep"><span class="cn">1</span><div class="cb"><strong>Crie o herói</strong><p>A ficha conta os pontos: 5 em atributos, 12 em perícias, até 4 pontos de Complicações.</p></div></li>
            <li class="cstep"><span class="cn">2</span><div class="cb"><strong>Abra uma campanha</strong><p>Escreva a primeira cena esperada. O Fator de Caos começa em 5.</p></div></li>
            <li class="cstep"><span class="cn">3</span><div class="cb"><strong>Pergunte ao Destino</strong><p>Escolha a chance e role. Dados iguais (11, 22, 33...) até o Caos trazem um Evento Aleatório.</p></div></li>
            <li class="cstep"><span class="cn">4</span><div class="cb"><strong>Use as Tabelas de Sentido</strong><p>Ações, Descrições e elementos para interpretar eventos e respostas abertas.</p></div></li>
            <li class="cstep"><span class="cn">5</span><div class="cb"><strong>Jogue Savage Worlds</strong><p>Clique nos dados da ficha para rolar com Dado Selvagem; o combate usa o Baralho de Ação.</p></div></li>
            <li class="cstep"><span class="cn">6</span><div class="cb"><strong>Feche e teste a próxima cena</strong><p>No controle (Caos −1) ou fora de controle (Caos +1). A próxima cena é testada contra o Caos.</p></div></li>
        </ol>
    </section>
</main>
@endsection

@extends('layouts.app')
@section('title', 'Início')
@section('subtitle', 'Savage Worlds + Mythic')

@section('body')
<main class="page">
    @if (session('status'))<div class="flash-msg">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="errors">{{ $errors->first() }}</div>@endif

    <div class="hero-title">
        <h1>Mesa solo</h1>
        <p class="muted" style="margin: 0">Crie o herói, abra uma campanha e pergunte ao oráculo. Tudo fica salvo no servidor.</p>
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
        <ol>
            <li><b>Crie o herói.</b> A ficha conta os pontos: 5 em atributos, 12 em perícias, até 4 pontos de Complicações.</li>
            <li><b>Abra uma campanha</b> e escreva a primeira cena esperada. O Fator de Caos começa em 5.</li>
            <li><b>Pergunte ao Destino</b> quando não souber o que acontece: escolha a chance e role. Dados iguais (11, 22, 33...) até o Caos trazem um Evento Aleatório.</li>
            <li><b>Use as Tabelas de Sentido</b> (Ações, Descrições e elementos) para interpretar eventos e respostas.</li>
            <li><b>Jogue as regras de Savage Worlds</b> normalmente: clique nos dados da ficha para rolar; o combate usa o Baralho de Ação.</li>
            <li><b>No fim da cena</b>, diga se o herói esteve no controle (Caos −1) ou não (Caos +1). Atualize enredos e PNJs.</li>
            <li><b>Nova cena:</b> o site testa a cena esperada contra o Caos — ela pode vir alterada ou interrompida.</li>
        </ol>
    </section>
</main>
@endsection

@extends('layouts.app')
@section('title', 'Início')
@section('subtitle', 'Savage Worlds + Mythic')

@section('body')
<main class="page">
    @if (session('status'))<div class="flash-msg">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="errors">{{ $errors->first() }}</div>@endif

    {{-- Breadcrumb pill bar (Wave) --}}
    <div class="wave-crumb">
        <span>Início &nbsp;/&nbsp; <strong>Savage Solo</strong></span>
        <span class="wave-crumb-meta">{{ $campaigns->count() }} {{ $campaigns->count() === 1 ? 'campanha' : 'campanhas' }} &middot; {{ $characters->count() }} {{ $characters->count() === 1 ? 'herói' : 'heróis' }}</span>
    </div>

    {{-- Editorial Hero --}}
    <section class="wave-hero">
        <span class="wave-eyebrow">Savage Worlds &middot; Mythic GME 2e</span>
        <h1>A forma mais limpa de jogar Savage Worlds Solo.</h1>
        <p class="wave-lead">
            Uma mesa solo completa em um só lugar — ficha automática da Edição Aventura, oráculo do Destino, Baralho de Ação e diário de cenas salvos no servidor.
        </p>
        <div class="wave-actions">
            <a class="btn primary" href="#nova-campanha">Começar campanha <span aria-hidden="true">&rarr;</span></a>
            <a class="btn" href="{{ route('guide') }}"><x-icon name="book" /> Guia de regras</a>
        </div>
    </section>

    {{-- Signature Dark 2-Column Card (Wave) --}}
    <section class="wave-dark-card" aria-label="Resumo do sistema">
        <div class="wave-dark-grid">
            <div class="wave-dark-col">
                <div class="wave-dark-label">Tudo incluso</div>
                <ul class="wave-check-list">
                    <li><span>ficha-swade</span><span class="ck">&#10003;</span></li>
                    <li><span>oraculo-mythic</span><span class="ck">&#10003;</span></li>
                    <li><span>baralho-de-acao</span><span class="ck">&#10003;</span></li>
                    <li><span>tabelas-de-sentido</span><span class="ck">&#10003;</span></li>
                    <li><span>bestiario-e-guia</span><span class="ck">&#10003;</span></li>
                    <li><span>diario-markdown</span><span class="ck">&#10003;</span></li>
                </ul>
            </div>
            <div class="wave-dark-col">
                <div class="wave-dark-label">Como começar</div>
                <ol class="wave-steps-list">
                    <li><b>1.</b> Crie seu herói — atributos, perícias e derivadas são calculados na hora</li>
                    <li><b>2.</b> Abra uma campanha e defina a primeira cena esperada (Caos 5)</li>
                    <li><b>3.</b> Pergunte ao Destino, role dados pela ficha e registre tudo no diário</li>
                </ol>
            </div>
        </div>
    </section>

    {{-- Workspace: Campanhas e Personagens --}}
    <div class="wave-section-head" id="nova-campanha">
        <span class="wave-eyebrow">Sua mesa</span>
        <h2>Campanhas e personagens.</h2>
    </div>

    <div class="g2">
        <section class="card">
            <div class="card-h"><h3>Campanhas</h3><span class="pill">{{ $campaigns->count() }}</span></div>
            <div class="stack">
                @forelse ($campaigns as $c)
                    <a class="tile" href="{{ route('campaigns.show', $c) }}">
                        <span class="tn">{{ $c->name }}</span>
                        <span class="small muted">{{ $c->setting ?: 'Sem cenário' }} &middot; Cena {{ $c->scene }} &middot; Caos {{ $c->chaos_factor }}</span>
                        <span class="small dim">{{ $c->characters_count }} herói(s) &middot; {{ $c->journal_count }} entradas &middot; {{ $c->updated_at->diffForHumans() }}</span>
                    </a>
                @empty
                    <p class="empty">Nenhuma campanha ainda. Crie a primeira abaixo.</p>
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
            <form method="post" action="{{ route('campaigns.import') }}" enctype="multipart/form-data" class="row wrap" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--line)">
                @csrf
                <input type="file" name="file" accept=".json,application/json" class="grow small" required>
                <button class="btn sm ghost"><x-icon name="upload" /> Importar JSON</button>
            </form>
        </section>

        <section class="card">
            <div class="card-h"><h3>Personagens</h3><span class="pill">{{ $characters->count() }}</span></div>
            <div class="stack">
                @forelse ($characters as $ch)
                    <a class="tile" href="{{ route('characters.show', $ch) }}">
                        <span class="tn">{{ $ch->name }}</span>
                        <span class="small muted">{{ $ch->data['race'] ?? '' }}{{ !empty($ch->data['concept']) ? ' · '.$ch->data['concept'] : '' }}</span>
                        <span class="small dim">{{ $ch->campaign ? 'Em: '.$ch->campaign->name : 'Sem campanha' }} &middot; {{ count($ch->data['advances'] ?? []) }} Progressos</span>
                    </a>
                @empty
                    <p class="empty">Nenhum personagem ainda. Crie seu primeiro herói abaixo.</p>
                @endforelse
            </div>
            <h4>Novo personagem</h4>
            <form method="post" action="{{ route('characters.store') }}" class="row">
                @csrf
                <input type="text" name="name" placeholder="Nome do herói" maxlength="120" class="grow">
                <button class="btn primary"><x-icon name="plus" /> Criar</button>
            </form>
            <form method="post" action="{{ route('characters.import') }}" enctype="multipart/form-data" class="row wrap" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--line)">
                @csrf
                <input type="file" name="file" accept=".json,application/json" class="grow small" required>
                <button class="btn sm ghost"><x-icon name="upload" /> Importar ficha</button>
            </form>
        </section>
    </div>

    {{-- 3-Column Hairline Feature Grid (Wave) --}}
    <div class="wave-section-head">
        <span class="wave-eyebrow">O ciclo solo</span>
        <h2>Tudo o que você precisa para jogar sem mestre.</h2>
    </div>

    <dl class="wave-features">
        <div class="wave-feature">
            <dt>Ficha completa SWADE</dt>
            <dd>Raças, 5 pontos em atributos, 12 em perícias, Complicações, Vantagens com checagem de requisitos, poderes, armas e derivadas automáticas.</dd>
        </div>
        <div class="wave-feature">
            <dt>Oráculo do Destino</dt>
            <dd>Tabela do Destino (d100) ou Teste do Destino (2d10) com 9 níveis de chance, Fator de Caos 1–9, respostas excepcionais e Eventos Aleatórios.</dd>
        </div>
        <div class="wave-feature">
            <dt>Tabelas de Sentido</dt>
            <dd>Ações, Descrições e 9 tabelas de elementos (Locais, Personagens, Objetos, Motivações, Nomes) para destravar qualquer cena.</dd>
        </div>
        <div class="wave-feature">
            <dt>Baralho de Ação e Combate</dt>
            <dd>54 cartas com Curingas, suporte a Focado, Rápido e Hesitante, bestiário integrado, ferimentos, Abalado e rolagem de dano com PA.</dd>
        </div>
        <div class="wave-feature">
            <dt>Cenas, Enredos e PNJs</dt>
            <dd>Teste a cena esperada contra o Caos (alterada ou interrompida), acompanhe trilhas de progresso com pontos de virada e listas com peso.</dd>
        </div>
        <div class="wave-feature">
            <dt>Diário e Exportação</dt>
            <dd>Cada rolagem, pergunta ao oráculo e nota vira entrada agrupada por cena. Exporte campanhas e fichas em JSON ou o diário em Markdown.</dd>
        </div>
    </dl>

    <div class="wave-pills" aria-label="Recursos">
        <span class="wave-pill">Savage Worlds</span>
        <span class="wave-pill">Mythic GME 2e</span>
        <span class="wave-pill">Dado Selvagem</span>
        <span class="wave-pill">Baralho de Ação</span>
        <span class="wave-pill">Bestiário</span>
        <span class="wave-pill">Export JSON &amp; MD</span>
    </div>

    <footer class="wave-footer">
        <div class="wave-footer-line">
            <svg class="brand-mark" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <rect x="2" y="2" width="7" height="7" rx="1.5" fill="currentColor"/>
                <rect x="11" y="2" width="7" height="7" rx="1.5" fill="currentColor" opacity=".32"/>
                <rect x="11" y="11" width="7" height="7" rx="1.5" fill="currentColor"/>
            </svg>
        </div>
        <p class="small dim">Savage Solo &middot; <a href="{{ route('guide') }}#mythic">Guia do Oráculo</a> &middot; <a href="{{ route('guide') }}">Regras e Bestiário</a></p>
    </footer>
</main>
@endsection

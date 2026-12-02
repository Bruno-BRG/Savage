@extends('layouts.app')
@section('title', $campaign->name)
@section('subtitle', $campaign->name)
@section('drawer', '1')

@section('menu')
    <div class="msec">Esta campanha</div>
    <a class="mbtn" href="{{ route('campaigns.export', $campaign) }}"><x-icon name="download" /> Exportar campanha (JSON)</a>
    <a class="mbtn" href="{{ route('campaigns.journal', $campaign) }}"><x-icon name="pen" /> Exportar diário (.md)</a>
    @foreach ($campaign->characters as $h)
        <a class="mbtn" href="{{ route('characters.show', $h) }}"><x-icon name="user" /> Ficha avulsa: {{ $h->name }}</a>
    @endforeach
@endsection

@section('body')
@php
    $urls = [
        'update' => route('campaigns.update', $campaign),
        'fate' => route('play.fate', $campaign),
        'event' => route('play.event', $campaign),
        'meaning' => route('play.meaning', $campaign),
        'scene' => route('play.scene', $campaign),
        'endScene' => route('play.endScene', $campaign),
        'discovery' => route('play.discovery', $campaign),
        'trait' => route('play.trait', $campaign),
        'damage' => route('play.damage', $campaign),
        'dice' => route('play.dice', $campaign),
        'table' => route('play.table', $campaign),
        'deal' => route('play.deal', $campaign),
        'endCombat' => route('play.endCombat', $campaign),
        'note' => route('play.note', $campaign),
        'entry' => route('play.entry.delete', [$campaign, '__ID__']),
    ];
    $tab = request('tab', 'aventura');
@endphp
<div x-data="play({
        campaign: {{ Js::from($campaign->only(['id', 'name', 'setting', 'chaos_factor', 'chaos_flavor', 'scene', 'scene_title', 'threads', 'npcs', 'keyed_scenes', 'combat', 'notes'])) }},
        heroes: {{ Js::from($campaign->characters->map(fn ($h) => ['id' => $h->id, 'name' => $h->name, 'data' => $h->data])) }},
        journal: {{ Js::from($journal) }},
        urls: {{ Js::from($urls) }},
        tab: {{ Js::from($tab) }}
    })">

    <nav class="tabs">
        <button class="tab" :class="{ on: tab === 'aventura' }" @click="tab = 'aventura'">Aventura</button>
        @foreach ($campaign->characters as $h)
            <button class="tab" :class="{ on: tab === 'hero-{{ $h->id }}' }" @click="tab = 'hero-{{ $h->id }}'">{{ $h->name }}</button>
        @endforeach
        <button class="tab" :class="{ on: tab === 'combate' }" @click="tab = 'combate'">Combate</button>
        <button class="tab" :class="{ on: tab === 'campanha' }" @click="tab = 'campanha'">Campanha</button>
    </nav>

    <div class="stage">
        <main class="view">

            {{-- ===================== AVENTURA ===================== --}}
            <div x-show="tab === 'aventura'">
                <div class="g2">
                    <div>
                        <section class="card mb">
                            <div class="card-h">
                                <h3 x-text="'Cena ' + c.scene"></h3>
                                <span class="save-badge" x-text="saving"></span>
                            </div>
                            <label class="lbl">Cena atual</label>
                            <textarea rows="2" x-model="c.scene_title" placeholder="Onde o herói está, o que espera que aconteça..."></textarea>

                            <h4>Fim da cena</h4>
                            <input type="text" x-model="endSummary" placeholder="Resumo da cena (opcional)">
                            <div class="row wrap" style="margin-top: 8px">
                                <button class="btn" @click="endScene(true)" title="Caos −1">No controle · Caos −1</button>
                                <button class="btn" @click="endScene(false)" title="Caos +1">Fora de controle · Caos +1</button>
                            </div>

                            <h4>Próxima cena</h4>
                            <div class="row wrap">
                                <input type="text" class="grow" x-model="sceneTitle" placeholder="Cena esperada" @keydown.enter="newScene(true)">
                                <button class="btn primary" @click="newScene(true)" title="Avança a cena sem rolar d10 (para quem usa dados físicos)">Avançar (+1)</button>
                                <button class="btn" @click="newScene(false)" title="Rola d10 digital contra o Fator de Caos">Testar d10</button>
                            </div>
                            <p class="small dim" style="margin: 6px 0 0">d10 ≤ Caos: ímpar = cena alterada, par = cena interrompida (Evento Aleatório).</p>
                        </section>

                        <section class="card mb">
                            <div class="card-h">
                                <h3>Fator de Caos</h3>
                                <div class="row" style="gap: 8px">
                                    <select :value="c.chaos_flavor || 'standard'" @change="setChaosFlavor($event.target.value)" style="width: auto; padding: 4px 28px 4px 8px; font-size: .82rem" title="Sabor de Caos (Mythic 2e p. 147)">
                                        <option value="standard">Caos Padrão</option>
                                        <option value="mid">Caos Médio</option>
                                        <option value="low">Caos Baixo</option>
                                        <option value="none">Sem Caos</option>
                                    </select>
                                    <span class="pill hi" x-text="c.chaos_factor"></span>
                                </div>
                            </div>
                            <div class="chaos">
                                <template x-for="n in 9"><button :disabled="c.chaos_flavor === 'none'" :class="{ on: c.chaos_factor === n, lit: n < c.chaos_factor }" @click="setChaos(n)" x-text="n"></button></template>
                            </div>
                            <p class="small dim" style="margin: 8px 0 0" x-text="(GAME.mythic.chaos_flavors || []).find(f => f.key === (c.chaos_flavor || 'standard'))?.hint || 'Caos alto: mais sim, mais eventos, cenas instáveis.'"></p>
                        </section>
                    </div>

                    <div>
                        <section class="card mb">
                            <div class="card-h"><h3>Enredos</h3><button class="btn sm ghost" @click="addThread()"><x-icon name="plus" /> Enredo</button></div>
                            <div class="list">
                                <template x-for="(t, i) in c.threads" :key="i">
                                    <div>
                                        <div class="li" :class="{ closed: t.closed }">
                                            <input type="text" x-model="t.name" placeholder="Objetivo, mistério, missão...">
                                            <span class="weight" title="Peso na lista (mais chance de ser sorteado)">
                                                <template x-for="w in 3"><button :class="{ on: (t.weight || 1) >= w }" @click="t.weight = w"></button></template>
                                            </span>
                                            <span class="row" style="gap: 2px">
                                                <button class="ib sm" @click="t.open = !t.open" title="Trilha de progresso"><x-icon name="chev" /></button>
                                                <button class="ib sm del" @click="c.threads.splice(i, 1)" title="Remover"><x-icon name="x" /></button>
                                            </span>
                                        </div>
                                        <div x-show="t.open" style="padding: 8px 6px 6px; display: grid; gap: 8px">
                                            <div class="row wrap">
                                                <span class="small muted">Progresso</span>
                                                <div class="boxes">
                                                    <template x-for="n in (t.size || 10)"><button class="box" :class="{ on: (t.progress || 0) >= n, flash: n % 5 === 0 }" @click="t.progress = t.progress === n ? n - 1 : n" x-text="n % 5 === 0 ? '★' : ''" style="width: 24px; height: 24px"></button></template>
                                                </div>
                                                <select x-model.number="t.size" style="width: auto; padding: 3px 26px 3px 6px"><option :value="10">10</option><option :value="15">15</option><option :value="20">20</option></select>
                                            </div>
                                            <div class="row wrap between">
                                                <div class="row wrap" style="gap: 10px">
                                                    <button class="btn sm primary" @click="discoverThread(t)" title="Mythic 2e: rola 1d10 + progresso atual e avança a trilha">Descoberta (1d10+<span x-text="t.progress || 0"></span>)</button>
                                                    <template x-for="fp in [5, 10, 15].filter(x => x < (t.size || 10))" :key="fp">
                                                        <label class="check small" title="Aconteceu um Flashpoint neste bloco?">
                                                            <input type="checkbox" :checked="t.fp && t.fp[fp]" @change="t.fp = Object.assign({}, t.fp || {}, { [fp]: $event.target.checked })">
                                                            <span x-text="'FP ' + fp"></span>
                                                        </label>
                                                    </template>
                                                </div>
                                                <label class="check small"><input type="checkbox" x-model="t.closed"> Fechado</label>
                                            </div>
                                            <p class="small dim" style="margin: 0">★ = Flashpoint (se chegar ao fim do bloco sem Flashpoint marcado, a próxima cena dispara um automaticamente).</p>
                                        </div>
                                    </div>
                                </template>
                                <p class="empty small" x-show="!c.threads.length">Os objetivos e mistérios da aventura.</p>
                            </div>
                        </section>

                        <section class="card mb">
                            <div class="card-h"><h3>Personagens (PNJs)</h3><button class="btn sm ghost" @click="addNpc()"><x-icon name="plus" /> PNJ</button></div>
                            <div class="list">
                                <template x-for="(n, i) in c.npcs" :key="i">
                                    <div class="li">
                                        <input type="text" x-model="n.name" placeholder="Nome e papel">
                                        <span class="weight"><template x-for="w in 3"><button :class="{ on: (n.weight || 1) >= w }" @click="n.weight = w"></button></template></span>
                                        <button class="ib sm del" @click="c.npcs.splice(i, 1)"><x-icon name="x" /></button>
                                    </div>
                                </template>
                                <p class="empty small" x-show="!c.npcs.length">Aliados, inimigos, rostos que voltam.</p>
                            </div>
                        </section>

                        <section class="card mb">
                            <div class="card-h"><h3>Cenas-Chave (Keyed Scenes)</h3><button class="btn sm ghost" @click="addKeyedScene()"><x-icon name="plus" /> Cena-Chave</button></div>
                            <div class="list">
                                <template x-for="(ks, i) in c.keyed_scenes" :key="i">
                                    <div class="ks-item" :class="{ closed: ks.done }">
                                        <div class="row between" style="gap: 6px">
                                            <input type="text" x-model="ks.trigger" placeholder="Gatilho (ex.: Se o herói demorar 3 cenas...)" class="grow">
                                            <div class="step" title="Contador opcional">
                                                <button @click="ks.count = Math.max(0, (ks.count || 0) - 1)">−</button>
                                                <span class="pill" x-text="(ks.count || 0) + (ks.max ? '/' + ks.max : '')"></span>
                                                <button @click="ks.count = (ks.count || 0) + 1">+</button>
                                            </div>
                                            <label class="check small" title="Cena já disparada"><input type="checkbox" x-model="ks.done"></label>
                                            <button class="ib sm del" @click="c.keyed_scenes.splice(i, 1)" title="Remover"><x-icon name="x" /></button>
                                        </div>
                                        <input type="text" class="bare small" x-model="ks.event" placeholder="Evento que acontece quando o gatilho dispara...">
                                    </div>
                                </template>
                                <p class="empty small" x-show="!c.keyed_scenes.length">Gatilhos e eventos em segundo plano (Mythic 2e p. 149).</p>
                            </div>
                        </section>
                    </div>
                </div>

                <section class="card">
                    <div class="card-h"><h3>Diário</h3><a class="btn sm ghost" href="{{ route('campaigns.journal', $campaign) }}"><x-icon name="download" /> .md</a></div>
                    <div class="stack mb">
                        <textarea x-model="noteText" rows="3" placeholder="O que acontece agora? (Ctrl+Enter para gravar)" @keydown.ctrl.enter="addNote()" @keydown.meta.enter="addNote()"></textarea>
                        <div class="row end"><button class="btn primary" @click="addNote()"><x-icon name="pen" /> Gravar no diário</button></div>
                    </div>
                    @include('partials.journal')
                </section>
            </div>

            {{-- ===================== HERÓIS ===================== --}}
            @foreach ($campaign->characters as $h)
                <div x-show="tab === 'hero-{{ $h->id }}'" x-cloak>
                    @include('partials.sheet', ['character' => $h, 'trait' => $urls['trait'], 'damage' => $urls['damage'], 'standalone' => false])
                </div>
            @endforeach

            {{-- ===================== COMBATE ===================== --}}
            <div x-show="tab === 'combate'" x-cloak>
                <section class="card mb">
                    <div class="card-h">
                        <h3 x-text="c.combat.round ? 'Rodada ' + c.combat.round : 'Combate'"></h3>
                        <div class="row wrap">
                            <button class="btn sm ghost" @click="addHeroes()"><x-icon name="user" /> Heróis</button>
                            <button class="btn sm ghost" @click="bestiaryOpen = true; bq = ''"><x-icon name="skull" /> Bestiário</button>
                            <button class="btn sm ghost" @click="addCombatant()"><x-icon name="plus" /> Extra</button>
                            <button class="btn sm primary" @click="deal()" :disabled="!cmb.length"><x-icon name="cards" /> Distribuir cartas</button>
                            <button class="btn sm danger" @click="endCombat()">Encerrar</button>
                        </div>
                    </div>
                    <p class="small dim" x-show="c.combat.deck?.shuffleNext">Saiu um Curinga: o baralho será embaralhado na próxima rodada. Quem tem o Curinga ganha +2 em rolagens e dano e age quando quiser.</p>
                    <div class="init">
                        <template x-for="(f, i) in cmb" :key="i">
                            <div class="cmb" :class="f.side">
                                <div class="card-face" :class="cardClass(f)" x-text="f.cardLabel || '—'"></div>
                                <div class="stack" style="gap: 6px">
                                    <div class="row wrap">
                                        <input type="text" x-model="f.name" style="max-width: 220px; font-family: var(--head); font-weight: 700">
                                        <select x-model="f.side" style="width: auto; padding: 4px"><option value="pc">Aliado</option><option value="foe">Inimigo</option></select>
                                        <label class="check"><input type="checkbox" x-model="f.wild"> Carta Selvagem</label>
                                        <label class="small row">Aparar <input type="number" class="mini" x-model.number="f.parry"></label>
                                        <label class="small row">Resist. <input type="number" class="mini" x-model.number="f.toughness"></label>
                                        <label class="small row">Arm. <input type="number" class="mini" x-model.number="f.armor"></label>
                                    </div>
                                    <div class="row wrap">
                                        <label class="check"><input type="checkbox" x-model="f.shaken"> Abalado</label>
                                        <span class="boxes" x-show="f.wild"><template x-for="n in 3"><button class="box bad" style="width: 24px; height: 24px" :class="{ on: f.wounds >= n }" @click="f.wounds = f.wounds === n ? n - 1 : n" x-text="'-' + n"></button></template></span>
                                        <label class="check"><input type="checkbox" x-model="f.out"> Fora de combate</label>
                                        <label class="small row" title="Focado: 2, Extremamente Focado: 3">Cartas <input type="number" class="mini" min="1" max="3" x-model.number="f.draws"></label>
                                        <label class="check" title="Rápido: troca cartas 5 ou menos"><input type="checkbox" x-model="f.quick"> Rápido</label>
                                        <label class="check" title="Hesitante: fica com a pior carta"><input type="checkbox" x-model="f.hesitant"> Hesitante</label>
                                    </div>
                                    <input type="text" class="bare small" x-model="f.notes" placeholder="Notas (ataques, habilidades...)">
                                </div>
                                <div class="stack" style="gap: 4px">
                                    <button class="btn sm" @click="hitFoe(f)" title="Usar a Resistência deste alvo no rolador de dano">Alvo</button>
                                    <button class="ib sm del" @click="cmb.splice(i, 1)"><x-icon name="x" /></button>
                                </div>
                            </div>
                        </template>
                        <p class="empty" x-show="!cmb.length">Adicione heróis, criaturas do bestiário ou extras. Depois distribua as cartas.</p>
                    </div>
                </section>
                <p class="small dim">Ordem: Ás → 2; empate: ♠ ♥ ♦ ♣. Curinga age quando quiser e ganha +2. A cada rodada, clique em "Distribuir cartas".</p>

                {{-- bestiário --}}
                <div class="modal-wrap" x-show="bestiaryOpen" x-cloak @click.self="bestiaryOpen = false">
                    <div class="modal">
                        <header><h3>Bestiário</h3><input type="search" x-model="bq" placeholder="Buscar..." style="max-width: 260px"><button class="ib" @click="bestiaryOpen = false"><x-icon name="x" /></button></header>
                        <div class="modal-body">
                            <template x-for="cr in creatures" :key="cr.name">
                                <button class="pick" @click="addCreature(cr)">
                                    <div class="row"><span class="pn grow" x-text="(cr.wildcard ? '★ ' : '') + cr.name"></span><span class="pill" x-text="'Aparar ' + cr.parry + ' · Resist. ' + cr.toughness"></span></div>
                                    <div class="ps" x-text="cr.attributes"></div>
                                    <div class="ps" x-text="cr.skills"></div>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===================== CAMPANHA ===================== --}}
            <div x-show="tab === 'campanha'" x-cloak>
                <div class="g2">
                    <section class="card">
                        <div class="card-h"><h3>Campanha</h3><span class="save-badge" x-text="saving"></span></div>
                        <div class="stack">
                            <label class="field"><span class="lbl">Nome</span><input type="text" x-model="c.name"></label>
                            <label class="field"><span class="lbl">Cenário / gênero</span><input type="text" x-model="c.setting"></label>
                        </div>
                    </section>
                    <section class="card">
                        <div class="card-h"><h3>Heróis</h3></div>
                        <div class="stack">
                            @foreach ($campaign->characters as $h)
                                <form method="post" action="{{ route('campaigns.attach', $campaign) }}" class="row">
                                    @csrf <input type="hidden" name="character_id" value="{{ $h->id }}"><input type="hidden" name="detach" value="1">
                                    <a href="{{ route('characters.show', $h) }}" class="grow">{{ $h->name }}</a>
                                    <button class="btn sm ghost">Tirar da campanha</button>
                                </form>
                            @endforeach
                            @if ($freeCharacters->count())
                                <form method="post" action="{{ route('campaigns.attach', $campaign) }}" class="row">
                                    @csrf
                                    <select name="character_id">@foreach ($freeCharacters as $fc)<option value="{{ $fc->id }}">{{ $fc->name }}</option>@endforeach</select>
                                    <button class="btn sm">Trazer</button>
                                </form>
                            @endif
                            <form method="post" action="{{ route('characters.store') }}" class="row">
                                @csrf <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
                                <input type="text" name="name" placeholder="Novo herói">
                                <button class="btn sm primary"><x-icon name="plus" /> Criar</button>
                            </form>
                        </div>
                    </section>
                </div>
                <section class="card mb">
                    <div class="card-h"><h3>Notas da campanha</h3></div>
                    <textarea x-model="c.notes" rows="14" placeholder="Mapa, facções, segredos, regras da casa..."></textarea>
                </section>
                <form method="post" action="{{ route('campaigns.destroy', $campaign) }}" onsubmit="return confirm('Apagar a campanha e todo o diário? Os heróis continuam existindo.')" class="row end">
                    @csrf @method('delete')
                    <button class="btn danger"><x-icon name="trash" /> Apagar campanha</button>
                </form>
            </div>
        </main>

        {{-- ===================== GAVETA ===================== --}}
        <aside class="drawer">
            <div class="drawer-body">
                @include('partials.drawer')
            </div>
        </aside>
    </div>
</div>
@endsection

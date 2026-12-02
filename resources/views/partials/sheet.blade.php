{{--
    Ficha de personagem (Alpine: componente "sheet" em public/js/app.js).
    Variáveis: $character, $trait (URL de rolagem), $damage (URL de dano), $standalone (bool)
--}}
<div x-data="sheet({
        id: {{ $character->id }},
        data: {{ Js::from($character->data) }},
        blank: window.BLANK,
        creation: {{ count($character->data['advances'] ?? []) ? 'false' : 'true' }},
        urls: { save: '{{ route('characters.update', $character) }}', trait: '{{ $trait }}', damage: '{{ $damage }}' }
    })">

    {{-- cabeçalho --}}
    <section class="card mb">
        <div class="sheet-head">
            <div class="field">
                <span class="lbl">Nome</span>
                <input type="text" class="name-in" x-model="d.name" placeholder="Nome do herói">
            </div>
            <div class="field">
                <span class="lbl">Conceito</span>
                <input type="text" x-model="d.concept" placeholder="Pistoleiro caçador de recompensas">
            </div>
            <div class="field">
                <span class="lbl">Raça</span>
                <select x-model="d.race">
                    <template x-for="r in GAME.races" :key="r.name"><option :value="r.name" x-text="r.name" :selected="r.name === d.race"></option></template>
                </select>
            </div>
            <div class="field">
                <span class="lbl">Estágio</span>
                <div class="row" style="height: 40px">
                    <span class="pill hi" x-text="rank"></span>
                    <span class="small muted" x-text="d.advances.length + ' Progressos'"></span>
                </div>
            </div>
        </div>
        <div class="row wrap" style="margin-top: 10px">
            <label class="check"><input type="checkbox" x-model="d.wildcard"> Carta Selvagem (rola o Dado Selvagem)</label>
            <label class="check"><input type="checkbox" x-model="showCreation"> Mostrar pontos de criação</label>
            <span class="grow"></span>
            <span class="save-badge" x-text="status"></span>
        </div>

        {{-- orçamento de criação --}}
        <div x-show="showCreation" x-transition style="margin-top: 12px; border-top: 1px solid var(--line); padding-top: 12px">
            <div class="budget">
                <span class="pill" :class="{ over: budget.attr.spent > budget.attr.budget }">Atributos <b x-text="budget.attr.spent"></b> / <span x-text="budget.attr.budget"></span></span>
                <span class="pill" :class="{ over: budget.skill.spent > budget.skill.budget }">Perícias <b x-text="budget.skill.spent"></b> / <span x-text="budget.skill.budget"></span></span>
                <span class="pill" :class="{ over: budget.hindranceSpent > budget.hindrancePoints }">Complicações: gastos <b x-text="budget.hindranceSpent"></b> de <span x-text="budget.hindrancePoints"></span> pts</span>
                <span class="pill" :class="{ over: budget.edges.taken > budget.edges.free + budget.edges.advances }">Vantagens <b x-text="budget.edges.taken"></b> (grátis <span x-text="budget.edges.free"></span> + Progressos <span x-text="budget.edges.advances"></span>)</span>
            </div>
            <p class="small muted" style="margin: 8px 0 6px">Gastar pontos de Complicação (2 pts = +1 atributo ou +1 Vantagem; 1 pt = +1 ponto de perícia ou dobrar o dinheiro inicial):</p>
            <div class="row wrap">
                <template x-for="o in [['attr','Atributo'],['edge','Vantagem'],['skill','Perícia'],['money','Dinheiro']]" :key="o[0]">
                    <span class="row" style="gap: 4px">
                        <span class="small" x-text="o[1] + ': ' + (d.hindranceSpend[o[0]] || 0)"></span>
                        <span class="step"><button @click="spend(o[0], -1)">−</button><button @click="spend(o[0], 1)">+</button></span>
                    </span>
                </template>
            </div>
            <p class="small dim" style="margin: 8px 0 0" x-show="race.abilities.length">
                <b x-text="race.name + ':'"></b>
                <template x-for="a in race.abilities"><span x-text="a.name + '. '"></span></template>
            </p>
        </div>
    </section>

    {{-- estado: ferimentos, fadiga, benes --}}
    <section class="card mb">
        <div class="status-row">
            <div>
                <span class="lbl">Ferimentos</span>
                <div class="boxes">
                    <template x-for="n in derived.maxWounds"><button class="box bad" :class="{ on: d.wounds >= n }" @click="setTrack('wounds', n)" x-text="'-' + Math.min(n, 3)"></button></template>
                    <button class="box bad" :class="{ on: d.incapacitated }" @click="d.incapacitated = !d.incapacitated" title="Incapacitado">✝</button>
                </div>
            </div>
            <div>
                <span class="lbl">Fadiga</span>
                <div class="boxes">
                    <template x-for="n in 2"><button class="box bad" :class="{ on: d.fatigue >= n }" @click="setTrack('fatigue', n)" x-text="'-' + n"></button></template>
                </div>
            </div>
            <div>
                <span class="lbl">Estados</span>
                <div class="row wrap">
                    <label class="check"><input type="checkbox" x-model="d.shaken"> Abalado</label>
                    <label class="check"><input type="checkbox" x-model="d.stunned"> Atordoado</label>
                    <label class="check"><input type="checkbox" x-model="d.distracted"> Distraído</label>
                    <label class="check"><input type="checkbox" x-model="d.vulnerable"> Vulnerável</label>
                </div>
            </div>
            <div>
                <span class="lbl">Benes <span class="dim" x-text="'(' + derived.bennies + ' por sessão)'"></span></span>
                <div class="bennies">
                    <span class="step"><button @click="d.bennies = Math.max(0, d.bennies - 1)">−</button></span>
                    <template x-for="n in d.bennies"><span class="benny"></span></template>
                    <span class="step"><button @click="d.bennies++">+</button></span>
                    <button class="btn sm ghost" @click="d.bennies = derived.bennies" title="Início de sessão">Repor</button>
                </div>
            </div>
            <div class="row wrap">
                <button class="btn sm" @click="unshake()">Recuperar (Esp)</button>
                <button class="btn sm" @click="soak()">Absorver (Vig)</button>
            </div>
        </div>
    </section>

    {{-- atributos e derivadas --}}
    <section class="card mb">
        <div class="card-h"><h3>Atributos</h3><span class="small muted">Clique no dado para rolar</span></div>
        <div class="attrs">
            <template x-for="a in GAME.attributes" :key="a.key">
                <div class="attr" :title="a.summary">
                    <span class="attr-n" x-text="a.name"></span>
                    <button class="die-btn" @click="rollAttr(a.key)" x-text="die(d.attributes[a.key])"></button>
                    <span class="step" x-show="showCreation"><button @click="stepAttr(a.key, -1)">−</button><button @click="stepAttr(a.key, 1)">+</button></span>
                </div>
            </template>
        </div>
        <div class="derived" style="margin-top: 12px">
            <div class="dv"><b x-text="derived.pace - Math.min(d.wounds, 3)"></b><span>Movimentação</span><small x-text="'base ' + derived.pace + ' · corrida ' + derived.runDie"></small></div>
            <div class="dv"><b x-text="derived.parry"></b><span>Aparar</span></div>
            <div class="dv"><b x-text="derived.toughness + (derived.armor ? ' (' + derived.armor + ')' : '')"></b><span>Resistência</span><small x-text="'Tamanho ' + derived.size"></small></div>
            <div class="dv"><b x-text="SW.sign(derived.penalty)"></b><span>Penalidade</span><small>ferimentos + fadiga</small></div>
            <div class="dv"><b x-text="derived.carried + '/' + derived.loadKg"></b><span>Carga (kg)</span><small :class="{ warn: derived.overload }" x-text="derived.overload ? 'Sobrecarregado: −2' : 'ok'"></small></div>
        </div>
        <details style="margin-top: 10px">
            <summary class="small muted">Ajustes manuais (itens mágicos, habilidades especiais)</summary>
            <div class="fgrid" style="margin-top: 8px">
                <label class="field"><span class="lbl">Movimentação</span><input type="number" x-model.number="d.mods.pace"></label>
                <label class="field"><span class="lbl">Aparar</span><input type="number" x-model.number="d.mods.parry"></label>
                <label class="field"><span class="lbl">Resistência</span><input type="number" x-model.number="d.mods.toughness"></label>
                <label class="field"><span class="lbl">Tamanho</span><input type="number" x-model.number="d.mods.size"></label>
            </div>
        </details>
    </section>

    {{-- barra de rolagem --}}
    <section class="card mb rollbar" style="position: sticky; top: calc(var(--top-h) + {{ ($standalone ?? false) ? '0px' : 'var(--tabs-h)' }} + 6px); z-index: 4; padding: 10px 14px">
        <div class="row wrap">
            <span class="lbl" style="margin: 0">Próxima rolagem</span>
            <label class="row small">Modificador <input type="number" class="mini" x-model.number="rollMod"></label>
            <label class="row small">Dificuldade <input type="number" class="mini" x-model.number="target" min="1"></label>
            <label class="check"><input type="checkbox" x-model="raise"> +d6 no dano (ampliação)</label>
            <span class="pill" :class="{ bad: penalty() < 0 }" x-text="'Penalidade automática ' + SW.sign(penalty())"></span>
        </div>
    </section>

    <div class="g2">
        {{-- perícias --}}
        <section class="card">
            <div class="card-h"><h3>Perícias</h3>
                <button class="btn sm ghost" @click="d.skills.push({ name: 'Idiomas (?)', attr: 'ast', step: 1, core: false, custom: true })"><x-icon name="plus" /> Perícia</button>
            </div>
            <div class="skills">
                <template x-for="(s, i) in d.skills" :key="i">
                    <div class="sk" :class="{ off: s.step === 0 }">
                        <span class="nm">
                            <template x-if="s.custom"><input type="text" class="bare" style="padding: 0; font-size: .95rem; font-family: var(--ui)" x-model="s.name"></template>
                            <template x-if="!s.custom"><span x-text="s.name"></span></template>
                            <small x-text="'(' + attrName(s.attr).slice(0, 3) + ')'"></small>
                        </span>
                        <button class="die-btn sm" :class="{ untrained: s.step === 0 }" @click="rollSkill(s)" x-text="die(s.step)"></button>
                        <span class="step" x-show="showCreation || s.custom">
                            <button @click="stepSkill(s, -1)">−</button><button @click="stepSkill(s, 1)">+</button>
                            <button x-show="s.custom" @click="d.skills.splice(i, 1)" title="Remover">×</button>
                        </span>
                    </div>
                </template>
            </div>
        </section>

        <div>
            {{-- complicações --}}
            <section class="card mb">
                <div class="card-h"><h3>Complicações</h3><button class="btn sm ghost" @click="open('hindrances')"><x-icon name="plus" /> Adicionar</button></div>
                <div class="items">
                    <template x-for="(h, i) in d.hindrances" :key="i">
                        <div class="item">
                            <div class="ih">
                                <span class="iname grow" x-text="h.name"></span>
                                <select x-model="h.type" style="width: auto; padding: 3px 6px" x-show="(h.options || '').includes('/')">
                                    <option>Menor</option><option>Maior</option>
                                </select>
                                <span class="pill" x-show="!(h.options || '').includes('/')" x-text="h.type"></span>
                                <button class="ib sm del" @click="remove('hindrances', i)"><x-icon name="x" /></button>
                            </div>
                            <div class="isum" x-text="hindInfo(h.name)?.summary"></div>
                            <input type="text" class="bare small" x-model="h.note" placeholder="detalhe (qual fobia, qual voto...)">
                        </div>
                    </template>
                    <p class="empty small" x-show="!d.hindrances.length">Até 4 pontos: Maior = 2, Menor = 1.</p>
                </div>
            </section>

            {{-- vantagens --}}
            <section class="card mb">
                <div class="card-h"><h3>Vantagens</h3><button class="btn sm ghost" @click="open('edges')"><x-icon name="plus" /> Adicionar</button></div>
                <div class="items">
                    <template x-for="(e, i) in d.edges" :key="i">
                        <div class="item" :class="{ 'req-bad': reqCheck(edgeInfo(e.name)?.requirements).some(r => r.ok === false) }">
                            <div class="ih">
                                <span class="iname grow" x-text="e.name"></span>
                                <span class="pill" x-text="edgeInfo(e.name)?.category || 'Outra'"></span>
                                <button class="ib sm del" @click="remove('edges', i)"><x-icon name="x" /></button>
                            </div>
                            <div class="isum" x-text="edgeInfo(e.name)?.summary"></div>
                            <div class="req">
                                <template x-for="r in reqCheck(edgeInfo(e.name)?.requirements)"><span :class="{ bad: r.ok === false }" x-text="(r.ok === false ? '✗ ' : r.ok ? '✓ ' : '? ') + r.text + '  '"></span></template>
                            </div>
                        </div>
                    </template>
                    <p class="empty small" x-show="!d.edges.length">Nenhuma Vantagem.</p>
                </div>
            </section>

            {{-- raça --}}
            <section class="card" x-show="race.abilities.length">
                <div class="card-h"><h3 x-text="'Raça: ' + race.name"></h3></div>
                <div class="items">
                    <template x-for="a in race.abilities"><div class="small"><b x-text="a.name + ':'"></b> <span class="muted" x-text="a.text"></span></div></template>
                </div>
            </section>
        </div>
    </div>

    {{-- poderes --}}
    <section class="card mb">
        <div class="card-h">
            <h3>Poderes</h3>
            <div class="row wrap">
                <select x-model="d.arcane.type" @change="setArcane($event.target.value)" style="width: auto">
                    <option value="">Sem Antecedente Arcano</option>
                    <template x-for="a in GAME.arcane"><option :value="a.name" x-text="'AA: ' + a.name" :selected="a.name === d.arcane.type"></option></template>
                </select>
                <button class="btn sm ghost" @click="open('powers')" x-show="d.arcane.type"><x-icon name="plus" /> Poder</button>
            </div>
        </div>
        <template x-if="d.arcane.type">
            <div class="stack">
                <div class="row wrap">
                    <span class="small muted" x-text="arcaneInfo ? 'Perícia: ' + arcaneInfo.skill + ' · poderes iniciais: ' + arcaneInfo.powers : ''"></span>
                    <span class="grow"></span>
                    <span class="lbl" style="margin: 0">Pontos de Poder</span>
                    <span class="step"><button @click="d.arcane.ppCur = Math.max(0, d.arcane.ppCur - 1)">−</button></span>
                    <input type="number" class="mini" x-model.number="d.arcane.ppCur">
                    <span class="step"><button @click="d.arcane.ppCur++">+</button></span>
                    <span>/</span><input type="number" class="mini" x-model.number="d.arcane.ppMax">
                    <button class="btn sm" x-show="arcaneInfo" @click="rollSkill(d.skills.find(s => s.name === arcaneInfo.skill) || { name: arcaneInfo.skill, step: 0 })">Ativar</button>
                </div>
                <div class="scroll-x">
                    <table class="tbl">
                        <thead><tr><th>Poder</th><th>PP</th><th>Dist.</th><th>Duração</th><th>Manifestação</th><th></th></tr></thead>
                        <tbody>
                            <template x-for="(p, i) in d.powers" :key="i">
                                <tr>
                                    <td><b x-text="p.name"></b><div class="small dim" x-text="powerInfo(p.name)?.summary"></div></td>
                                    <td style="width: 60px"><input type="text" x-model="p.pp"></td>
                                    <td x-text="p.range"></td><td x-text="p.duration"></td>
                                    <td><input type="text" x-model="p.trapping" placeholder="bola de fogo, luz sagrada..."></td>
                                    <td><button class="ib sm del" @click="remove('powers', i)"><x-icon name="x" /></button></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
        <p class="small muted" x-show="!d.arcane.type">Escolha um Antecedente Arcano (e pegue a Vantagem Antecedente Arcano) para usar poderes.</p>
    </section>

    {{-- equipamento --}}
    <section class="card mb">
        <div class="card-h">
            <h3>Armas</h3>
            <div class="row wrap">
                <button class="btn sm ghost" @click="open('melee')"><x-icon name="plus" /> Corpo a corpo</button>
                <button class="btn sm ghost" @click="open('ranged')"><x-icon name="plus" /> A distância</button>
                <button class="btn sm ghost" @click="d.weapons.push({ name: 'Arma', damage: 'For+d4', range: '', ap: 0, rof: '', shots: '', minStr: '', weight: 0, notes: '' })">Em branco</button>
            </div>
        </div>
        <div class="scroll-x">
            <table class="tbl">
                <thead><tr><th>Arma</th><th>Dano</th><th>Dist.</th><th>PA</th><th>CdT</th><th>Tiros</th><th>For Mín</th><th>Notas</th><th></th></tr></thead>
                <tbody>
                    <template x-for="(w, i) in d.weapons" :key="i">
                        <tr>
                            <td style="min-width: 150px"><input type="text" x-model="w.name"></td>
                            <td style="width: 100px"><input type="text" x-model="w.damage"></td>
                            <td style="width: 100px"><input type="text" x-model="w.range"></td>
                            <td style="width: 50px"><input type="text" x-model="w.ap"></td>
                            <td style="width: 50px"><input type="text" x-model="w.rof"></td>
                            <td style="width: 60px"><input type="text" x-model="w.shots"></td>
                            <td style="width: 60px"><input type="text" x-model="w.minStr"></td>
                            <td style="min-width: 120px"><input type="text" x-model="w.notes"></td>
                            <td style="white-space: nowrap">
                                <button class="btn sm" @click="attack(w)">Ataque</button>
                                <button class="btn sm" @click="damage(w)">Dano</button>
                                <button class="ib sm del" @click="remove('weapons', i)"><x-icon name="x" /></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
            <p class="empty small" x-show="!d.weapons.length">Sem armas. Punhos: For (sem dado extra).</p>
        </div>
    </section>

    <div class="g2">
        <section class="card">
            <div class="card-h"><h3>Armadura e escudo</h3>
                <div class="row"><button class="btn sm ghost" @click="open('armor')"><x-icon name="plus" /> Armadura</button><button class="btn sm ghost" @click="open('shields')"><x-icon name="plus" /> Escudo</button></div>
            </div>
            <div class="items">
                <template x-for="(a, i) in d.armor" :key="i">
                    <div class="item"><div class="ih">
                        <label class="check"><input type="checkbox" x-model="a.worn" title="Vestindo"></label>
                        <span class="iname grow" x-text="a.name"></span>
                        <span class="pill" x-text="'+' + a.armor"></span>
                        <span class="small dim" x-text="a.location"></span>
                        <button class="ib sm del" @click="remove('armor', i)"><x-icon name="x" /></button>
                    </div></div>
                </template>
                <template x-if="d.shield">
                    <div class="item"><div class="ih">
                        <span class="iname grow" x-text="d.shield.name"></span>
                        <span class="pill" x-text="'Aparar +' + d.shield.parry"></span>
                        <span class="small dim" x-text="d.shield.cover ? 'Cobertura ' + d.shield.cover : ''"></span>
                        <button class="ib sm del" @click="d.shield = null"><x-icon name="x" /></button>
                    </div></div>
                </template>
                <p class="small dim">A Resistência usa a melhor armadura vestida no tronco.</p>
            </div>
        </section>

        <section class="card">
            <div class="card-h"><h3>Equipamento</h3>
                <div class="row"><button class="btn sm ghost" @click="open('gear')"><x-icon name="plus" /> Item</button><button class="btn sm ghost" @click="d.gear.push({ name: '', qty: 1, weight: 0, notes: '' })">Em branco</button></div>
            </div>
            <div class="row" style="margin-bottom: 8px"><span class="lbl" style="margin: 0">Dinheiro $</span><input type="number" step="any" class="mini" style="width: 110px" x-model.number="d.money"></div>
            <div class="scroll-x">
                <table class="tbl">
                    <thead><tr><th>Item</th><th>Qtd</th><th>Peso</th><th>Notas</th><th></th></tr></thead>
                    <tbody>
                        <template x-for="(g, i) in d.gear" :key="i">
                            <tr>
                                <td><input type="text" x-model="g.name"></td>
                                <td style="width: 60px"><input type="number" x-model.number="g.qty"></td>
                                <td style="width: 70px"><input type="number" step="any" x-model.number="g.weight"></td>
                                <td><input type="text" x-model="g.notes"></td>
                                <td><button class="ib sm del" @click="remove('gear', i)"><x-icon name="x" /></button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="g2">
        <section class="card">
            <div class="card-h"><h3>Progressos</h3><button class="btn sm ghost" @click="d.advances.push({ text: '' })"><x-icon name="plus" /> Progresso</button></div>
            <div class="items">
                <template x-for="(a, i) in d.advances" :key="i">
                    <div class="row">
                        <span class="pill" x-text="(i + 1) + ' · ' + SW.RANKS[SW.rankOf(i)].slice(0, 3)"></span>
                        <input type="text" x-model="a.text" placeholder="Nova Vantagem, +1 perícia, atributo...">
                        <button class="ib sm del" @click="remove('advances', i)"><x-icon name="x" /></button>
                    </div>
                </template>
                <p class="small dim">Novato 0–3 · Experiente 4–7 · Veterano 8–11 · Heroico 12–15 · Lendário 16+</p>
            </div>
        </section>
        <section class="card">
            <div class="card-h"><h3>História e notas</h3></div>
            <textarea x-model="d.background" rows="4" placeholder="De onde vem, o que quer, quem ama..."></textarea>
            <textarea x-model="d.notes" rows="4" placeholder="Notas" style="margin-top: 8px"></textarea>
        </section>
    </div>

    @if ($standalone ?? false)
        <section class="card">
            <div class="card-h"><h3>Últimas rolagens</h3><span class="small dim">Na campanha, as rolagens vão para o diário.</span></div>
            <div class="journal">
                <template x-for="(e, i) in log" :key="i">
                    <div class="entry" :class="'k-' + e.kind"><div class="eh"><span class="et" x-text="e.title"></span></div><div class="eb" x-text="e.body"></div></div>
                </template>
                <p class="empty small" x-show="!log.length">Clique em um dado para rolar.</p>
            </div>
        </section>
    @endif

    {{-- seletor --}}
    <div class="modal-wrap" x-show="picker" x-cloak @click.self="picker = null" @keydown.escape.window="picker = null">
        <div class="modal">
            <header>
                <h3 x-text="({ hindrances: 'Complicações', edges: 'Vantagens', powers: 'Poderes', melee: 'Armas corpo a corpo', ranged: 'Armas a distância', armor: 'Armaduras', shields: 'Escudos', gear: 'Equipamento' })[picker]"></h3>
                <input type="search" x-model="pq" placeholder="Buscar..." style="max-width: 260px" x-ref="pq">
                <button class="ib" @click="picker = null"><x-icon name="x" /></button>
            </header>
            <div class="modal-body">
                <div class="chips" x-show="pickCats.length">
                    <button class="chip" :class="{ on: !pcat }" @click="pcat = ''">Todas</button>
                    <template x-for="c in pickCats"><button class="chip" :class="{ on: pcat === c }" @click="pcat = c" x-text="c"></button></template>
                </div>
                <template x-for="x in pickList" :key="x.name">
                    <button class="pick" @click="choose(x)">
                        <div class="row">
                            <span class="pn grow" x-text="x.name"></span>
                            <span class="pill" x-show="x.type" x-text="x.type"></span>
                            <span class="pill" x-show="x.rank" x-text="x.rank ? ('Est. ' + x.rank + ' · ' + x.pp + ' PP') : ''"></span>
                            <span class="pill" x-show="x.cost !== undefined" x-text="'$' + x.cost"></span>
                        </div>
                        <div class="ps" x-text="x.summary || [x.damage, x.range, x.armor !== undefined ? 'Armadura +' + x.armor : '', x.parry !== undefined ? 'Aparar +' + x.parry : '', x.location, x.notes, x.weight !== undefined ? x.weight + ' kg' : ''].filter(Boolean).join(' · ')"></div>
                        <div class="req" x-show="x.requirements">
                            <template x-for="r in reqCheck(x.requirements)"><span :class="{ bad: r.ok === false }" x-text="(r.ok === false ? '✗ ' : r.ok ? '✓ ' : '? ') + r.text + '  '"></span></template>
                        </div>
                    </button>
                </template>
                <p class="empty" x-show="!pickList.length">Nada encontrado.</p>
            </div>
        </div>
    </div>
</div>

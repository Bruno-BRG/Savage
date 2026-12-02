{{-- Gaveta da direita: escudo do mestre com tabelas completas (para dados físicos) + roladores opcionais. --}}

<details class="dsec" open>
    <summary><span class="dsec-t"><x-icon name="table" /> Tabelas</span><x-icon name="chev" class="chev" /></summary>
    <div class="dsec-b">
        <div class="seg" style="width: 100%; display: grid; grid-template-columns: 1fr 1fr 1fr">
            <button :class="{ on: tableTab === 'mythic' }" @click="tableTab = 'mythic'">Mythic 2e</button>
            <button :class="{ on: tableTab === 'words' }" @click="tableTab = 'words'">Palavras</button>
            <button :class="{ on: tableTab === 'savage' }" @click="tableTab = 'savage'">Savage</button>
        </div>

        {{-- ================= TABELAS MYTHIC 2E ================= --}}
        <div class="stack" style="gap: 8px" x-show="tableTab === 'mythic'">
            {{-- Tabela do Destino para o Caos atual --}}
            <details class="dtbl" open>
                <summary>
                    <span class="dtbl-n">Tabela do Destino (d100)</span>
                    <span class="pill hi" x-text="'Caos ' + c.chaos_factor"></span>
                </summary>
                <div class="dtbl-b">
                    <table class="tbl compact mono-num">
                        <thead><tr><th>Chance</th><th>Ex. Sim</th><th>Sim ≤</th><th>Ex. Não</th></tr></thead>
                        <tbody>
                            <template x-for="o in GAME.mythic.odds" :key="o.key">
                                <tr :class="{ 'row-hi': odds === o.key }" @click="odds = o.key" style="cursor: pointer">
                                    <td x-text="o.name"></td>
                                    <td class="ok" x-text="exYesFor(chanceFor(o.key))"></td>
                                    <td><b x-text="chanceFor(o.key)"></b></td>
                                    <td class="warn" x-text="exNoFor(chanceFor(o.key))"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    <p class="small dim" style="margin: 6px 0 0">Dados iguais (11–99) com dígito ≤ Caos disparam Evento Aleatório.</p>
                </div>
            </details>

            {{-- Teste do Destino (2d10) --}}
            <details class="dtbl">
                <summary>
                    <span class="dtbl-n">Teste do Destino (2d10)</span>
                    <span class="pill">11+ Sim</span>
                </summary>
                <div class="dtbl-b">
                    <p class="small muted" style="margin-bottom: 6px">18+ Ex. Sim · 11–17 Sim · 5–10 Não · 4− Ex. Não · Iguais ≤ Caos: Evento.</p>
                    <table class="tbl compact mono-num">
                        <thead><tr><th>Chance</th><th>Mod</th><th>Caos</th><th>Mod</th></tr></thead>
                        <tbody>
                            <template x-for="(o, idx) in GAME.mythic.odds" :key="o.key">
                                <tr>
                                    <td x-text="o.name"></td>
                                    <td x-text="SW.sign(GAME.mythic.fate_check.odds[o.key])"></td>
                                    <td x-text="idx + 1"></td>
                                    <td x-text="SW.sign(GAME.mythic.fate_check.chaos[String(idx + 1)])"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </details>

            {{-- Foco do Evento --}}
            <details class="dtbl">
                <summary>
                    <span class="dtbl-n">Foco do Evento</span>
                    <span class="row" style="gap: 6px">
                        <span class="pill">1d100</span>
                        <button type="button" class="btn sm" @click.stop.prevent="randomEvent()">Rolar</button>
                    </span>
                </summary>
                <div class="dtbl-b">
                    <table class="tbl compact">
                        <thead><tr><th>d100</th><th>Foco</th></tr></thead>
                        <tbody>
                            <template x-for="f in GAME.mythic.event_focus" :key="f.min">
                                <tr>
                                    <td class="rng" x-text="f.min + '–' + f.max"></td>
                                    <td><b x-text="f.name"></b><div class="small muted" x-text="f.hint"></div></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </details>

            {{-- Ajuste de Cena --}}
            <details class="dtbl">
                <summary>
                    <span class="dtbl-n">Ajuste de Cena</span>
                    <span class="pill">1d10</span>
                </summary>
                <div class="dtbl-b">
                    <table class="tbl compact">
                        <thead><tr><th>d10</th><th>Ajuste</th></tr></thead>
                        <tbody>
                            <template x-for="a in GAME.mythic.scene_adjust" :key="a.min">
                                <tr>
                                    <td class="rng" x-text="a.max > a.min ? (a.min + '–' + a.max) : a.min"></td>
                                    <td x-text="a.text"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </details>

            {{-- Teste de Descoberta de Enredo --}}
            <details class="dtbl">
                <summary>
                    <span class="dtbl-n">Descoberta de Enredo</span>
                    <span class="pill">1d10 + P</span>
                </summary>
                <div class="dtbl-b">
                    <table class="tbl compact">
                        <thead><tr><th>Total</th><th>Resultado</th></tr></thead>
                        <tbody>
                            <template x-for="d in GAME.mythic.thread_discovery" :key="d.min">
                                <tr>
                                    <td class="rng" x-text="d.max >= 99 ? (d.min + '+') : (d.max > d.min ? (d.min + '–' + d.max) : d.min)"></td>
                                    <td><b x-text="d.label"></b><div class="small muted" x-text="d.hint"></div></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </details>

            {{-- Comportamento & Estatísticas de PNJ --}}
            <details class="dtbl">
                <summary>
                    <span class="dtbl-n">Comportamento &amp; Stats PNJ</span>
                    <span class="pill">p. 217</span>
                </summary>
                <div class="dtbl-b">
                    <h5 style="margin-top: 2px">Ação do PNJ ("O PNJ faz X?")</h5>
                    <table class="tbl compact">
                        <tbody>
                            <tr><td class="rng ok">Sim</td><td x-text="GAME.mythic.npc_behavior.yes"></td></tr>
                            <tr><td class="rng warn">Não</td><td x-text="GAME.mythic.npc_behavior.no"></td></tr>
                            <tr><td class="rng ok">Ex. Sim</td><td x-text="GAME.mythic.npc_behavior.ex_yes"></td></tr>
                            <tr><td class="rng warn">Ex. Não</td><td x-text="GAME.mythic.npc_behavior.ex_no"></td></tr>
                            <tr><td class="rng">Evento</td><td x-text="GAME.mythic.npc_behavior.event"></td></tr>
                        </tbody>
                    </table>
                    <h5>Estatística ("Tem atributo X?")</h5>
                    <table class="tbl compact">
                        <tbody>
                            <tr><td class="rng ok">Sim</td><td x-text="GAME.mythic.npc_statistics.yes"></td></tr>
                            <tr><td class="rng ok">Ex. Sim</td><td x-text="GAME.mythic.npc_statistics.ex_yes"></td></tr>
                            <tr><td class="rng warn">Não</td><td x-text="GAME.mythic.npc_statistics.no"></td></tr>
                            <tr><td class="rng warn">Ex. Não</td><td x-text="GAME.mythic.npc_statistics.ex_no"></td></tr>
                            <tr><td class="rng">Evento</td><td x-text="GAME.mythic.npc_statistics.event"></td></tr>
                        </tbody>
                    </table>
                </div>
            </details>
        </div>

        {{-- ================= TABELAS DE PALAVRAS (D100 FÍSICO) ================= --}}
        <div class="stack" style="gap: 8px" x-show="tableTab === 'words'" x-cloak>
            <div class="row">
                <select x-model="wordTable" class="grow">
                    <template x-for="opt in wordTableOptions" :key="opt.key">
                        <option :value="opt.key" x-text="opt.label"></option>
                    </template>
                </select>
                <button type="button" class="btn sm" @click="rollCurrentWordTable()" title="Rolar digitalmente se quiser">Rolar</button>
            </div>
            <input type="search" x-model="wordLookup" placeholder="Ir para número (ex.: 47) ou filtrar palavra...">
            <div class="wgrid">
                <template x-for="item in currentWords" :key="item.n">
                    <div class="wcell"><span class="wn" x-text="String(item.n).padStart(2, '0')"></span><span x-text="item.w"></span></div>
                </template>
            </div>
        </div>

        {{-- ================= TABELAS SAVAGE WORLDS ================= --}}
        <div class="stack" style="gap: 8px" x-show="tableTab === 'savage'" x-cloak>
            <label class="row between small">
                <span class="muted">Modificador (ao rolar digital)</span>
                <input type="number" class="mini" x-model.number="tableMod">
            </label>
            <template x-for="t in GAME.tables" :key="t.key">
                <details class="dtbl">
                    <summary>
                        <span class="dtbl-n" x-text="t.name"></span>
                        <span class="row" style="gap: 6px">
                            <span class="pill" x-text="t.dice === 'card' ? 'carta' : t.dice"></span>
                            <button type="button" class="btn sm" @click.stop.prevent="rollTable(t.key)">Rolar</button>
                        </span>
                    </summary>
                    <div class="dtbl-b">
                        <p class="small muted" style="margin-bottom: 6px" x-show="t.note" x-text="t.note"></p>
                        <table class="tbl compact">
                            <tbody>
                                <template x-for="(row, idx) in t.rows" :key="idx">
                                    <tr>
                                        <td class="rng" x-text="row.suit ? row.suit : (row.max >= 99 ? (row.min + '+') : (row.max > row.min ? (row.min + '–' + row.max) : row.min))"></td>
                                        <td x-text="row.text"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </details>
            </template>
        </div>

        <a class="small" href="{{ route('guide') }}#mythic" target="_blank">Abrir guia completo (Tabela 1–9 completa)</a>
    </div>
</details>

<details class="dsec">
    <summary><span class="dsec-t"><x-icon name="eye" /> Oráculo (Rolador)</span><x-icon name="chev" class="chev" /></summary>
    <div class="dsec-b">
        <input type="text" x-model="question" placeholder="Pergunta de sim ou não" @keydown.enter="ask()">
        <div class="chips">
            <template x-for="o in GAME.mythic.odds" :key="o.key">
                <button class="chip" :class="{ on: odds === o.key }" @click="odds = o.key" x-text="o.name + (method === 'chart' ? ' ' + chanceFor(o.key) + '%' : '')"></button>
            </template>
        </div>
        <div class="row wrap between">
            <div class="seg" title="Modo de interpretação da pergunta">
                <button :class="{ on: fateContext === 'normal' }" @click="fateContext = 'normal'">Normal</button>
                <button :class="{ on: fateContext === 'npc_behavior' }" @click="fateContext = 'npc_behavior'" title="Comportamento de PNJ (Mythic 2e p. 109)">Ação PNJ</button>
                <button :class="{ on: fateContext === 'npc_stats' }" @click="fateContext = 'npc_stats'" title="Estatísticas de PNJ (Mythic 2e p. 127)">Atrib. PNJ</button>
            </div>
            <div class="seg">
                <button :class="{ on: method === 'chart' }" @click="method = 'chart'" title="Tabela do Destino: d100">d100</button>
                <button :class="{ on: method === 'check' }" @click="method = 'check'" title="Teste do Destino: 2d10 + modificadores">2d10</button>
            </div>
        </div>
        <div class="row between">
            <span class="small muted" x-text="'Caos ' + c.chaos_factor + (c.chaos_flavor && c.chaos_flavor !== 'standard' ? ' · ' + c.chaos_flavor : '')"></span>
            <button class="btn primary" @click="ask()"><x-icon name="eye" /> Perguntar</button>
        </div>

        <template x-if="last">
            <div class="result-big">
                <template x-if="last.kind === 'fate'">
                    <div>
                        <div class="small muted" x-text="last.question || 'Pergunta ao Destino'"></div>
                        <div class="answer" :class="last.yes ? 'yes' : 'no'" x-text="last.answer"></div>
                        <div class="small dim" x-text="last.method === 'chart' ? ('d100 = ' + last.roll + ' contra ' + last.chance + '%') : ('2d10 ' + last.dice.join('+') + ' ' + SW.sign(last.modifier) + ' = ' + last.roll)"></div>
                        <template x-if="last.contextHint"><div class="small" style="margin-top: 5px; color: var(--gold2)" x-text="last.contextHint"></div></template>
                        <template x-if="last.randomEvent"><div class="warn small" style="margin-top: 4px">Dados iguais: Evento Aleatório! Veja o diário.</div></template>
                    </div>
                </template>
                <template x-if="last.kind === 'event'">
                    <div>
                        <div class="small muted">Evento Aleatório</div>
                        <div class="answer" style="font-size: 1.05rem" x-text="last.focus + (last.target ? ' → ' + last.target : '')"></div>
                        <div x-text="last.meaning.text"></div>
                        <div class="small dim" x-text="last.hint"></div>
                    </div>
                </template>
                <template x-if="last.kind === 'meaning'">
                    <div><div class="small muted" x-text="last.table"></div><div class="answer" style="font-size: 1.1rem" x-text="last.text"></div></div>
                </template>
                <template x-if="last.kind === 'discovery'">
                    <div>
                        <div class="small muted" x-text="'Descoberta · ' + last.thread"></div>
                        <div class="answer" style="font-size: 1.08rem" x-text="last.label"></div>
                        <div class="small dim" x-text="'1d10 (' + last.die + ') + Progresso (' + last.progress + ') = ' + last.total"></div>
                        <div class="small" style="margin-top: 4px" x-text="last.hint"></div>
                        <div class="small muted" style="margin-top: 3px" x-text="'Sentido: ' + last.meaning.text"></div>
                    </div>
                </template>
                <template x-if="last.kind === 'scene'">
                    <div>
                        <div class="answer" style="font-size: 1.1rem" x-text="last.label"></div>
                        <div class="small dim" x-text="'d10 = ' + last.roll + ' contra Caos ' + last.chaos"></div>
                        <template x-for="a in last.adjustments"><div x-text="'• ' + a.text"></div></template>
                        <template x-if="last.event"><div x-text="last.event.focus + (last.event.target ? ' → ' + last.event.target : '') + ' · ' + last.event.meaning.text"></div></template>
                    </div>
                </template>
            </div>
        </template>

        <div class="row wrap">
            <button class="btn sm" @click="randomEvent()"><x-icon name="bolt" /> Evento</button>
            <button class="btn sm" @click="meaning('acoes')">Ações</button>
            <button class="btn sm" @click="meaning('descricoes')">Descrições</button>
        </div>
        <div class="row">
            <select x-model="element">
                <template x-for="el in GAME.mythic.elements" :key="el"><option :value="el" x-text="el"></option></template>
            </select>
            <button class="btn sm" @click="meaning(element, 'element')">2 palavras</button>
        </div>
    </div>
</details>

<details class="dsec" id="sec-dados">
    <summary><span class="dsec-t"><x-icon name="dice" /> Dados (Rolador)</span><x-icon name="chev" class="chev" /></summary>
    <div class="dsec-b">
        <span class="lbl">Rolagem de Característica</span>
        <div class="chips">
            <template x-for="s in [4, 6, 8, 10, 12]"><button class="chip" :class="{ on: dr.die === s }" @click="dr.die = s" x-text="'d' + s"></button></template>
        </div>
        <div class="row wrap">
            <label class="row small">Mod <input type="number" class="mini" x-model.number="dr.mod"></label>
            <label class="row small">Dif. <input type="number" class="mini" x-model.number="dr.target"></label>
            <label class="check"><input type="checkbox" x-model="dr.wild"> Dado Selvagem</label>
        </div>
        <div class="row"><input type="text" x-model="dr.label" placeholder="O quê? (Lutar, Furtividade...)"><button class="btn primary" @click="rollTrait()">Rolar</button></div>

        <span class="lbl" style="margin-top: 6px">Dano</span>
        <div class="row">
            <input type="text" x-model="dmg.expr" placeholder="2d6+1 ou d8+d6">
            <label class="check" title="Ampliação no ataque: +1d6"><input type="checkbox" x-model="dmg.raise"> +d6</label>
        </div>
        <div class="row wrap">
            <label class="row small">Resist. <input type="number" class="mini" x-model="dmg.toughness" placeholder="—"></label>
            <label class="row small">Arm. <input type="number" class="mini" x-model.number="dmg.armor"></label>
            <label class="row small">PA <input type="number" class="mini" x-model.number="dmg.ap"></label>
            <button class="btn" @click="rollDamage()">Dano</button>
        </div>
        <span class="small dim" x-show="dmg.label" x-text="dmg.label"></span>

        <span class="lbl" style="margin-top: 6px">Outros dados</span>
        <div class="row"><input type="text" x-model="expr" @keydown.enter="rollExpr()"><button class="btn" @click="rollExpr()">Rolar</button></div>
        <div class="chips">
            <template x-for="e in ['d6', 'd10', 'd20', 'd100', '2d6', '3d6']"><button class="chip" @click="rollExpr(e)" x-text="e"></button></template>
        </div>
    </div>
</details>

<details class="dsec">
    <summary><span class="dsec-t"><x-icon name="book" /> Referência</span><x-icon name="chev" class="chev" /></summary>
    <div class="dsec-b">
        <input type="search" x-model="ref" placeholder="Buscar regra (cobertura, abalado...)">
        <template x-for="r in refRules" :key="r.title">
            <div><h5 x-text="r.title"></h5><ul class="small" style="margin: 0"><template x-for="it in r.items"><li x-text="it"></li></template></ul></div>
        </template>
        <a class="small" href="{{ route('guide') }}" target="_blank">Guia completo: Vantagens, Complicações, poderes, equipamento, bestiário</a>
    </div>
</details>

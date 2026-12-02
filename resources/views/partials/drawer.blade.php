{{-- Gaveta da direita: oráculo Mythic, dados, tabelas e referência (componente "play"). --}}

<details class="dsec" open>
    <summary><span class="dsec-t"><x-icon name="eye" /> Oráculo</span><x-icon name="chev" class="chev" /></summary>
    <div class="dsec-b">
        <input type="text" x-model="question" placeholder="Pergunta de sim ou não" @keydown.enter="ask()">
        <div class="chips">
            <template x-for="o in GAME.mythic.odds" :key="o.key">
                <button class="chip" :class="{ on: odds === o.key }" @click="odds = o.key" x-text="o.name + (method === 'chart' ? ' ' + chanceFor(o.key) + '%' : '')"></button>
            </template>
        </div>
        <div class="row between">
            <div class="seg">
                <button :class="{ on: method === 'chart' }" @click="method = 'chart'" title="Tabela do Destino: d100">d100</button>
                <button :class="{ on: method === 'check' }" @click="method = 'check'" title="Teste do Destino: 2d10 + modificadores">2d10</button>
            </div>
            <span class="small muted" x-text="'Caos ' + c.chaos_factor"></span>
            <button class="btn primary" @click="ask()"><x-icon name="eye" /> Perguntar</button>
        </div>

        <template x-if="last">
            <div class="result-big">
                <template x-if="last.kind === 'fate'">
                    <div>
                        <div class="small muted" x-text="last.question || 'Pergunta ao Destino'"></div>
                        <div class="answer" :class="last.yes ? 'yes' : 'no'" x-text="last.answer"></div>
                        <div class="small dim" x-text="last.method === 'chart' ? ('d100 ' + last.roll + ' contra ' + last.chance + '%') : ('2d10 ' + last.dice.join('+') + ' ' + SW.sign(last.modifier) + ' = ' + last.roll)"></div>
                        <template x-if="last.randomEvent"><div class="warn small" style="margin-top: 4px">Dados iguais: Evento Aleatório! Veja o diário.</div></template>
                    </div>
                </template>
                <template x-if="last.kind === 'event'">
                    <div>
                        <div class="small muted">Evento Aleatório</div>
                        <div class="answer" style="font-size: 1.1rem" x-text="last.focus + (last.target ? ' → ' + last.target : '')"></div>
                        <div x-text="last.meaning.text"></div>
                        <div class="small dim" x-text="last.hint"></div>
                    </div>
                </template>
                <template x-if="last.kind === 'meaning'">
                    <div><div class="small muted" x-text="last.table"></div><div class="answer" style="font-size: 1.15rem" x-text="last.text"></div></div>
                </template>
                <template x-if="last.kind === 'scene'">
                    <div>
                        <div class="answer" style="font-size: 1.15rem" x-text="last.label"></div>
                        <div class="small dim" x-text="'d10 = ' + last.roll + ' contra Caos ' + last.chaos"></div>
                        <template x-for="a in last.adjustments"><div x-text="'• ' + a.text"></div></template>
                        <template x-if="last.event"><div x-text="last.event.focus + (last.event.target ? ' → ' + last.event.target : '') + ' · ' + last.event.meaning.text"></div></template>
                    </div>
                </template>
            </div>
        </template>

        <div class="row wrap">
            <button class="btn sm" @click="randomEvent()"><x-icon name="bolt" /> Evento aleatório</button>
            <button class="btn sm" @click="meaning('acoes')">Ações</button>
            <button class="btn sm" @click="meaning('descricoes')">Descrições</button>
        </div>
        <div class="row">
            <select x-model="element">
                <template x-for="el in GAME.mythic.elements"><option :value="el" x-text="el"></option></template>
            </select>
            <button class="btn sm" @click="meaning(element, 'element')">Rolar</button>
        </div>
        <a class="small" href="{{ route('guide') }}#mythic" target="_blank">Como usar o oráculo · Tabela do Destino</a>
    </div>
</details>

<details class="dsec" id="sec-dados" open>
    <summary><span class="dsec-t"><x-icon name="dice" /> Dados</span><x-icon name="chev" class="chev" /></summary>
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
    <summary><span class="dsec-t"><x-icon name="table" /> Tabelas</span><x-icon name="chev" class="chev" /></summary>
    <div class="dsec-b">
        <label class="row small">Modificador (Medo, Reação) <input type="number" class="mini" x-model.number="tableMod"></label>
        <template x-for="t in GAME.tables" :key="t.key">
            <button class="pick" @click="rollTable(t.key)">
                <div class="row"><span class="pn grow" x-text="t.name"></span><span class="pill" x-text="t.dice === 'card' ? 'carta' : t.dice"></span></div>
                <div class="ps" x-text="t.note"></div>
            </button>
        </template>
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

@extends('layouts.app')
@section('title', 'Guia')
@section('subtitle', 'Guia')

@section('body')
<main class="page" x-data="guide">
    <div class="guide-nav">
        <input type="search" x-model="q" placeholder="Buscar em todo o guia..." style="max-width: 300px">
        @foreach (['mythic' => 'Oráculo', 'criacao' => 'Criação', 'racas' => 'Raças', 'pericias' => 'Perícias', 'complicacoes' => 'Complicações', 'vantagens' => 'Vantagens', 'poderes' => 'Poderes', 'equipamento' => 'Equipamento', 'tabelas' => 'Tabelas', 'regras' => 'Regras', 'bestiario' => 'Bestiário'] as $id => $t)
            <a class="chip" href="#{{ $id }}">{{ $t }}</a>
        @endforeach
    </div>

    {{-- ============ MYTHIC ============ --}}
    <section class="card mb gsec" id="mythic" x-show="match('oráculo mythic destino caos evento cena sentido')">
        <div class="card-h"><h3>Oráculo (Mythic GME)</h3></div>
        <div class="g2">
            <div>
                <h4>O ciclo de jogo</h4>
                <ol class="small">
                    <li><b>Cena esperada.</b> Imagine o que deve acontecer. Role d10: maior que o Caos, a cena começa como esperado. Igual ou menor e ímpar: <b>cena alterada</b> (Tabela de Ajuste). Par: <b>cena interrompida</b> (Evento Aleatório no lugar).</li>
                    <li><b>Jogue.</b> Quando não souber algo, faça uma <b>pergunta de sim ou não</b>. Escolha a chance (do ponto de vista da lógica) e role.</li>
                    <li><b>Interprete.</b> "Excepcional" é um sim ou não mais forte. Use as tabelas de Sentido para detalhes abertos ("o que ele quer?").</li>
                    <li><b>Evento Aleatório.</b> Na Tabela do Destino, dados iguais (11, 22, 33...) com o dígito ≤ Caos. No Teste do Destino, dois d10 iguais ≤ Caos. Role o foco e o sentido.</li>
                    <li><b>Fim de cena.</b> Atualize as listas de Enredos e PNJs. Herói no controle: Caos −1. Fora de controle: Caos +1 (limites 1 e 9).</li>
                </ol>
                <h4>Teste do Destino (2d10)</h4>
                <p class="small">Some 2d10 + chance + caos. 18+ Sim excepcional · 11–17 Sim · 5–10 Não · 4− Não excepcional.</p>
                <table class="tbl small">
                    <tr><th>Chance</th><th>Mod</th><th>Caos</th><th>Mod</th></tr>
                    @foreach ($mythicData['odds'] as $i => $o)
                        <tr><td>{{ $o['name'] }}</td><td>{{ sprintf('%+d', $mythicData['fate_check']['odds'][$o['key']]) }}</td>
                            <td>{{ $i + 1 }}</td><td>{{ sprintf('%+d', $mythicData['fate_check']['chaos'][(string) ($i + 1)]) }}</td></tr>
                    @endforeach
                </table>
            </div>
            <div>
                <h4>Foco do Evento (d100)</h4>
                <table class="tbl small">
                    @foreach ($mythicData['event_focus'] as $f)
                        <tr><td style="white-space: nowrap">{{ $f['min'] }}–{{ $f['max'] }}</td><td><b>{{ $f['name'] }}</b> <span class="muted">{{ $f['hint'] }}</span></td></tr>
                    @endforeach
                </table>
                <h4>Ajuste de Cena (d10)</h4>
                <table class="tbl small">
                    @foreach ($mythicData['scene_adjust'] as $a)
                        <tr><td>{{ $a['min'] }}{{ $a['max'] > $a['min'] ? '–'.$a['max'] : '' }}</td><td>{{ $a['text'] }}</td></tr>
                    @endforeach
                </table>
            </div>
        </div>
        <h4>Tabela do Destino (d100: chance de Sim)</h4>
        <p class="small muted">Role igual ou menor para Sim. Um quinto da chance (ou menos) é Sim excepcional; acima de 100 − um quinto do resto é Não excepcional.</p>
        <div class="scroll-x">
            <table class="tbl fchart">
                <tr><th>Chance \ Caos</th>@for ($i = 1; $i <= 9; $i++)<th>{{ $i }}</th>@endfor</tr>
                @foreach ($fateChart as $row)
                    <tr><td>{{ $row['name'] }}</td>@foreach ($row['values'] as $i => $v)<td class="{{ $i === 4 ? 'hl' : '' }}">{{ $v }}</td>@endforeach</tr>
                @endforeach
            </table>
        </div>
        <h4>Tabelas de Sentido</h4>
        <p class="small muted">Role as duas colunas e junte as palavras. Leia como inspiração, não como ordem. As listas são próprias deste site e ficam em <code>resources/data/mythic.json</code>.</p>
        <div class="g2">
            @foreach ($mythicData['meaning'] as $t)
                @foreach ($t['parts'] as $p)
                    <details><summary><b>{{ $t['name'] }} — {{ $p['name'] }}</b> <span class="dim small">({{ count($p['words']) }})</span></summary><p class="small muted">{{ implode(', ', $p['words']) }}</p></details>
                @endforeach
            @endforeach
            @foreach ($mythicData['elements'] as $name => $words)
                <details><summary><b>{{ $name }}</b> <span class="dim small">({{ count($words) }})</span></summary><p class="small muted">{{ implode(', ', $words) }}</p></details>
            @endforeach
        </div>
    </section>

    {{-- ============ CRIAÇÃO ============ --}}
    <section class="card mb gsec" id="criacao" x-show="match('criação personagem pontos atributos perícias complicações vantagens equipamento')">
        <div class="card-h"><h3>Criação de personagem</h3></div>
        <ol class="small">
            <li><b>Conceito</b> e <b>Raça</b> (aplique as habilidades raciais).</li>
            <li><b>Complicações:</b> até 4 pontos (Maior = 2, Menor = 1). 2 pontos: +1 tipo de atributo ou uma Vantagem. 1 ponto: +1 ponto de perícia ou dobrar o dinheiro inicial.</li>
            <li><b>Atributos:</b> começam em d4; 5 pontos, cada tipo custa 1. Máximo d12 (salvo raça).</li>
            <li><b>Perícias:</b> Atletismo, Conhecimento Geral, Furtividade, Perceber e Persuadir começam em d4 grátis. 12 pontos. Cada tipo custa 1 até o dado do atributo ligado; acima disso, 2.</li>
            <li><b>Derivadas:</b> Movimentação 6; Aparar = 2 + metade de Lutar; Resistência = 2 + metade do Vigor + Armadura.</li>
            <li><b>Equipamento:</b> $500 para comprar.</li>
        </ol>
    </section>

    {{-- ============ RAÇAS ============ --}}
    <section class="card mb gsec" id="racas">
        <div class="card-h"><h3>Raças</h3></div>
        <div class="g2">
            @foreach ($game['races'] as $r)
                <div class="item" x-show="match(@js($r['name'].' '.$r['summary'].' '.collect($r['abilities'])->pluck('name')->implode(' ')))">
                    <div class="iname">{{ $r['name'] }}</div>
                    <div class="isum">{{ $r['summary'] }}</div>
                    <ul class="small" style="margin: 4px 0 0">@foreach ($r['abilities'] as $a)<li><b>{{ $a['name'] }}:</b> {{ $a['text'] }}</li>@endforeach</ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============ PERÍCIAS ============ --}}
    <section class="card mb gsec" id="pericias">
        <div class="card-h"><h3>Atributos e perícias</h3></div>
        <table class="tbl">
            @foreach ($game['attributes'] as $a)
                <tr x-show="match(@js($a['name'].' '.$a['summary']))"><td><b>{{ $a['name'] }}</b></td><td class="muted">atributo</td><td>{{ $a['summary'] }}</td></tr>
            @endforeach
            @foreach ($game['skills'] as $s)
                <tr x-show="match(@js($s['name'].' '.$s['summary']))"><td><b>{{ $s['name'] }}</b>{{ $s['core'] ? ' ★' : '' }}</td><td class="muted">{{ collect($game['attributes'])->firstWhere('key', $s['attr'])['name'] }}</td><td>{{ $s['summary'] }}</td></tr>
            @endforeach
        </table>
        <p class="small dim">★ perícia básica: começa em d4.</p>
    </section>

    {{-- ============ COMPLICAÇÕES ============ --}}
    <section class="card mb gsec" id="complicacoes">
        <div class="card-h"><h3>Complicações</h3><span class="pill">{{ count($game['hindrances']) }}</span></div>
        <table class="tbl">
            @foreach ($game['hindrances'] as $h)
                <tr x-show="match(@js($h['name'].' '.$h['summary']))"><td style="white-space: nowrap"><b>{{ $h['name'] }}</b></td><td class="muted" style="white-space: nowrap">{{ $h['type'] }}</td><td>{{ $h['summary'] }}</td></tr>
            @endforeach
        </table>
    </section>

    {{-- ============ VANTAGENS ============ --}}
    <section class="card mb gsec" id="vantagens">
        <div class="card-h"><h3>Vantagens</h3><span class="pill">{{ count($game['edges']) }}</span></div>
        @foreach (collect($game['edges'])->groupBy('category') as $cat => $edges)
            <h4>{{ $cat }}</h4>
            <table class="tbl">
                @foreach ($edges as $e)
                    <tr x-show="match(@js($e['name'].' '.$e['summary'].' '.$e['requirements'].' '.$cat))"><td style="white-space: nowrap"><b>{{ $e['name'] }}</b></td><td class="muted small" style="min-width: 110px">{{ $e['requirements'] }}</td><td>{{ $e['summary'] }}</td></tr>
                @endforeach
            </table>
        @endforeach
        <p class="small dim">Requisitos: N Novato, E Experiente, V Veterano, H Heroico, L Lendário, CS Carta Selvagem, AA Antecedente Arcano.</p>
    </section>

    {{-- ============ PODERES ============ --}}
    <section class="card mb gsec" id="poderes">
        <div class="card-h"><h3>Poderes</h3><span class="pill">{{ count($game['powers']) }}</span></div>
        <h4>Antecedentes Arcanos</h4>
        <table class="tbl">
            <tr><th>Antecedente</th><th>Perícia</th><th>Poderes</th><th>PP</th><th></th></tr>
            @foreach ($game['arcane'] as $a)
                <tr x-show="match(@js($a['name'].' '.$a['skill'].' '.$a['summary']))"><td><b>{{ $a['name'] }}</b></td><td>{{ $a['skill'] }}</td><td>{{ $a['powers'] }}</td><td>{{ $a['pp'] }}</td><td class="small muted">{{ $a['summary'] }}</td></tr>
            @endforeach
        </table>
        <h4>Lista de poderes</h4>
        <div class="scroll-x">
            <table class="tbl">
                <tr><th>Poder</th><th>Est.</th><th>PP</th><th>Dist.</th><th>Dur.</th><th>Resumo</th></tr>
                @foreach ($game['powers'] as $p)
                    <tr x-show="match(@js($p['name'].' '.$p['summary']))"><td><b>{{ $p['name'] }}</b></td><td>{{ $p['rank'] }}</td><td>{{ $p['pp'] }}</td><td>{{ $p['range'] }}</td><td>{{ $p['duration'] }}</td><td>{{ $p['summary'] }}</td></tr>
                @endforeach
            </table>
        </div>
        <p class="small dim">As = Astúcia em quadros · T = Toque · I = Instantâneo · E = Especial. Ampliações e modificadores: veja o livro, Capítulo 5.</p>
    </section>

    {{-- ============ EQUIPAMENTO ============ --}}
    <section class="card mb gsec" id="equipamento">
        <div class="card-h"><h3>Equipamento</h3></div>
        <h4>Armas corpo a corpo</h4>
        <div class="scroll-x"><table class="tbl">
            <tr><th>Arma</th><th>Dano</th><th>For Mín</th><th>Peso</th><th>$</th><th>Era</th><th>Notas</th></tr>
            @foreach ($game['gear']['melee'] as $w)
                <tr x-show="match(@js(implode(' ', $w)))"><td><b>{{ $w['name'] }}</b></td><td>{{ $w['damage'] }}</td><td>{{ $w['minStr'] }}</td><td>{{ $w['weight'] }}</td><td>{{ $w['cost'] }}</td><td>{{ $w['era'] }}</td><td class="small">{{ $w['notes'] }}</td></tr>
            @endforeach
        </table></div>
        <h4>Armas a distância</h4>
        <div class="scroll-x"><table class="tbl">
            <tr><th>Arma</th><th>Dist.</th><th>Dano</th><th>PA</th><th>CdT</th><th>Tiros</th><th>For Mín</th><th>Peso</th><th>$</th><th>Notas</th></tr>
            @foreach ($game['gear']['ranged'] as $w)
                <tr x-show="match(@js(implode(' ', $w)))"><td><b>{{ $w['name'] }}</b></td><td>{{ $w['range'] }}</td><td>{{ $w['damage'] }}</td><td>{{ $w['ap'] }}</td><td>{{ $w['rof'] }}</td><td>{{ $w['shots'] }}</td><td>{{ $w['minStr'] }}</td><td>{{ $w['weight'] }}</td><td>{{ $w['cost'] }}</td><td class="small">{{ $w['notes'] }}</td></tr>
            @endforeach
        </table></div>
        <div class="g2" style="margin-top: 10px">
            <div>
                <h4>Armaduras</h4>
                <table class="tbl small">
                    <tr><th>Item</th><th>Arm.</th><th>For</th><th>Peso</th><th>$</th><th>Local</th></tr>
                    @foreach ($game['gear']['armor'] as $a)
                        <tr x-show="match(@js(implode(' ', $a)))"><td>{{ $a['name'] }}</td><td>+{{ $a['armor'] }}</td><td>{{ $a['minStr'] }}</td><td>{{ $a['weight'] }}</td><td>{{ $a['cost'] }}</td><td>{{ $a['location'] }}</td></tr>
                    @endforeach
                </table>
                <p class="small dim">* Reduz o dano de balas em 4 (moderna) ou de lasers (pele energética).</p>
                <h4>Escudos</h4>
                <table class="tbl small">
                    <tr><th>Escudo</th><th>Aparar</th><th>Cobertura</th><th>For</th><th>$</th></tr>
                    @foreach ($game['gear']['shields'] as $s)
                        <tr><td>{{ $s['name'] }}</td><td>+{{ $s['parry'] }}</td><td>{{ $s['cover'] ?: '—' }}</td><td>{{ $s['minStr'] }}</td><td>{{ $s['cost'] }}</td></tr>
                    @endforeach
                </table>
                <h4>Carga</h4>
                <p class="small">@foreach ($game['gear']['load'] as $l){{ $l['str'] }}: {{ $l['kg'] }} kg · @endforeach Sobrecarregado: −2 em Movimentação, Agilidade e perícias ligadas.</p>
            </div>
            <div>
                <h4>Equipamento comum</h4>
                <table class="tbl small">
                    <tr><th>Item</th><th>$</th><th>Peso</th><th>Notas</th></tr>
                    @foreach ($game['gear']['gear'] as $g)
                        <tr x-show="match(@js(implode(' ', $g)))"><td>{{ $g['name'] }}</td><td>{{ $g['cost'] }}</td><td>{{ $g['weight'] }}</td><td>{{ $g['notes'] }}</td></tr>
                    @endforeach
                </table>
            </div>
        </div>
    </section>

    {{-- ============ TABELAS ============ --}}
    <section class="card mb gsec" id="tabelas">
        <div class="card-h"><h3>Tabelas</h3><span class="small muted">Role na gaveta da campanha (ícone de dados).</span></div>
        <div class="g2">
            @foreach ($game['tables'] as $t)
                <div x-show="match(@js($t['name'].' '.collect($t['rows'])->pluck('text')->implode(' ')))">
                    <h4>{{ $t['name'] }} <span class="dim small">({{ $t['dice'] === 'card' ? 'carta' : $t['dice'] }})</span></h4>
                    @if ($t['note'])<p class="small muted">{{ $t['note'] }}</p>@endif
                    <table class="tbl small">
                        @foreach ($t['rows'] as $r)
                            <tr>
                                <td style="white-space: nowrap">{{ $r['suit'] ?? ($r['min'] === $r['max'] ? $r['min'] : max($r['min'], 0).'–'.($r['max'] >= 99 ? '+' : $r['max'])) }}</td>
                                <td>{{ $r['text'] }}
                                    @isset($r['sub'])<ul style="margin: 4px 0 0">@foreach ($r['sub']['rows'] as $s)<li>{{ $s['min'] }}–{{ $s['max'] }}: {{ $s['text'] }}</li>@endforeach</ul>@endisset
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============ REGRAS ============ --}}
    <section class="card mb gsec" id="regras">
        <div class="card-h"><h3>Regras rápidas</h3></div>
        <div class="g3">
            @foreach ($game['rules'] as $r)
                <div x-show="match(@js($r['title'].' '.implode(' ', $r['items'])))">
                    <h4>{{ $r['title'] }}</h4>
                    <ul class="small">@foreach ($r['items'] as $it)<li>{{ $it }}</li>@endforeach</ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============ BESTIÁRIO ============ --}}
    <section class="card mb gsec" id="bestiario">
        <div class="card-h"><h3>Bestiário</h3><span class="pill">{{ count($game['bestiary']) }}</span></div>
        <div class="g2">
            @foreach ($game['bestiary'] as $b)
                <div class="item creature" x-show="match(@js($b['name'].' '.$b['description'].' '.implode(' ', $b['special'])))">
                    <div class="row"><span class="iname grow">{{ $b['wildcard'] ? '★ ' : '' }}{{ $b['name'] }}</span><span class="pill">Mov {{ $b['pace'] }} · Apa {{ $b['parry'] }} · Res {{ $b['toughness'] }}</span></div>
                    <p class="isum small">{{ $b['description'] }}</p>
                    <div class="stats"><b>Atributos:</b> {{ $b['attributes'] }}</div>
                    <div class="stats"><b>Perícias:</b> {{ $b['skills'] }}</div>
                    @if ($b['edges'] && $b['edges'] !== '—')<div class="stats"><b>Vantagens:</b> {{ $b['edges'] }}</div>@endif
                    @if ($b['hindrances'] && $b['hindrances'] !== '—')<div class="stats"><b>Complicações:</b> {{ $b['hindrances'] }}</div>@endif
                    @if ($b['gear'])<div class="stats"><b>Equipamento:</b> {{ $b['gear'] }}</div>@endif
                    @if ($b['special'])<ul class="small" style="margin: 4px 0 0">@foreach ($b['special'] as $s)<li>{{ $s }}</li>@endforeach</ul>@endif
                </div>
            @endforeach
        </div>
        <p class="small dim">★ normalmente Carta Selvagem.</p>
    </section>
</main>
@endsection

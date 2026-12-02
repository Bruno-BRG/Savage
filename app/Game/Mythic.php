<?php

namespace App\Game;

use App\Support\GameData;
use InvalidArgumentException;

/**
 * Oráculo no estilo do Mythic Game Master Emulator (2ª edição).
 *
 * - Pergunta ao Destino (Tabela do Destino em d100, ou Teste do Destino em 2d10) + Sabores de Caos.
 * - Comportamento e Estatísticas de PNJ (p. 109, 127, 217).
 * - Eventos Aleatórios (foco do evento + tabela de sentido).
 * - Tabelas de sentido (Ações, Descrições) e de elementos (2 palavras).
 * - Teste de cena (cena esperada, alterada ou interrompida).
 * - Teste de Descoberta de Enredo (1d10 + Progresso, p. 137, 219).
 *
 * As listas de palavras e as probabilidades ficam em resources/data/mythic.json.
 */
class Mythic
{
    public const CHAOS_FLAVORS = ['standard', 'mid', 'low', 'none'];

    public function __construct(private Dice $dice, private GameData $data) {}

    private function m(): array
    {
        return $this->data->get('mythic');
    }

    public function odds(string $key): array
    {
        foreach ($this->m()['odds'] as $o) {
            if ($o['key'] === $key) {
                return $o;
            }
        }
        throw new InvalidArgumentException("Chance desconhecida: {$key}");
    }

    /**
     * Converte o Fator de Caos (1–9) conforme o Sabor de Caos da campanha (Mythic 2e, p. 147–148, 221).
     */
    public function effectiveChaos(int $chaos, string $flavor = 'standard'): int
    {
        $chaos = $this->clampChaos($chaos);

        return match ($flavor) {
            'mid' => match (true) {
                $chaos <= 1 => 3,
                $chaos <= 3 => 4,
                $chaos <= 6 => 5,
                $chaos <= 8 => 6,
                default => 7,
            },
            'low' => match (true) {
                $chaos <= 2 => 4,
                $chaos <= 7 => 5,
                default => 6,
            },
            'none' => 5,
            default => $chaos,
        };
    }

    /**
     * Chance de "Sim" na Tabela do Destino (1–99).
     * Cada passo de chance e cada ponto de caos efetivo acima/abaixo de 5 move uma coluna na escala.
     */
    public function chance(string $odds, int $chaos, string $flavor = 'standard'): int
    {
        $steps = $this->m()['chart_steps'];
        $mid = intdiv(count($steps), 2);
        $eff = $this->effectiveChaos($chaos, $flavor);
        $i = $mid + $this->odds($odds)['shift'] + ($eff - 5);
        $i = max(0, min(count($steps) - 1, $i));

        return $steps[$i];
    }

    /** Limiar de Sim Excepcional (roll <= valor) — 0 significa impossível (X). */
    public function exceptionalYesMax(int $chance): int
    {
        if ($chance <= 1) {
            return 0;
        }
        if ($chance >= 99) {
            return 20;
        }

        return intdiv($chance, 5);
    }

    /** Limiar de Não Excepcional (roll >= valor) — 101 significa impossível (X). */
    public function exceptionalNoMin(int $chance): int
    {
        if ($chance >= 99) {
            return 101;
        }
        if ($chance <= 1) {
            return 81;
        }

        return 101 - intdiv(100 - $chance, 5);
    }

    /** Tabela completa (linhas = chance, colunas = caos 1–9) para mostrar na tela. */
    public function chart(string $flavor = 'standard'): array
    {
        $rows = [];
        foreach ($this->m()['odds'] as $o) {
            $cols = [];
            for ($cf = 1; $cf <= 9; $cf++) {
                $cols[] = $this->chance($o['key'], $cf, $flavor);
            }
            $rows[] = ['name' => $o['name'], 'values' => $cols];
        }

        return $rows;
    }

    /**
     * Pergunta de sim ou não.
     *
     * @param  string  $method   "chart" (d100) ou "check" (2d10)
     * @param  string  $flavor   "standard" | "mid" | "low" | "none"
     * @param  string  $context  "normal" | "npc_behavior" | "npc_stats"
     */
    public function fate(string $odds, int $chaos, string $method = 'chart', string $flavor = 'standard', string $context = 'normal'): array
    {
        $chaos = $this->clampChaos($chaos);
        $r = $method === 'check'
            ? $this->fateCheck($odds, $chaos, $flavor)
            : $this->fateChart($odds, $chaos, $flavor);

        $r['flavor'] = $flavor;
        $r['context'] = $context;
        $r['contextHint'] = $this->contextHint($context, $r['yes'], $r['exceptional'], $r['randomEvent']);

        return $r;
    }

    private function fateChart(string $odds, int $chaos, string $flavor): array
    {
        $chance = $this->chance($odds, $chaos, $flavor);
        $roll = $this->dice->d100();
        $yes = $roll <= $chance;
        $exYes = $roll <= $this->exceptionalYesMax($chance);
        $exNo = $roll >= $this->exceptionalNoMin($chance);

        // Evento Aleatório: dezena e unidade iguais (11, 22 ... 99) e o dígito <= Caos.
        $eventChaos = $flavor === 'none' ? 5 : $chaos;
        $digit = $roll % 10;
        $event = $roll < 100 && $roll > 10 && $roll % 11 === 0 && $digit <= $eventChaos;

        return [
            'method' => 'chart',
            'odds' => $this->odds($odds)['name'],
            'chaos' => $chaos,
            'chance' => $chance,
            'roll' => $roll,
            'yes' => $yes,
            'exceptional' => $yes ? $exYes : $exNo,
            'answer' => $this->answer($yes, $yes ? $exYes : $exNo),
            'randomEvent' => $event,
        ];
    }

    private function fateCheck(string $odds, int $chaos, string $flavor): array
    {
        $fc = $this->m()['fate_check'];
        $eff = $this->effectiveChaos($chaos, $flavor);
        $a = $this->dice->roll(10);
        $b = $this->dice->roll(10);
        $mod = $fc['odds'][$odds] + $fc['chaos'][(string) $eff];
        $total = $a + $b + $mod;
        $yes = $total >= 11;
        $exceptional = $total >= 18 || $total <= 4;
        $eventChaos = $flavor === 'none' ? 5 : $chaos;

        return [
            'method' => 'check',
            'odds' => $this->odds($odds)['name'],
            'chaos' => $chaos,
            'dice' => [$a, $b],
            'modifier' => $mod,
            'roll' => $total,
            'yes' => $yes,
            'exceptional' => $exceptional,
            'answer' => $this->answer($yes, $exceptional),
            'randomEvent' => $a === $b && $a <= $eventChaos,
        ];
    }

    private function contextHint(string $context, bool $yes, bool $exceptional, bool $randomEvent): ?string
    {
        $key = match (true) {
            $yes && $exceptional => 'ex_yes',
            $yes => 'yes',
            $exceptional => 'ex_no',
            default => 'no',
        };

        $table = match ($context) {
            'npc_behavior' => $this->m()['npc_behavior'] ?? null,
            'npc_stats' => $this->m()['npc_statistics'] ?? null,
            default => null,
        };
        if (! $table) {
            return null;
        }

        $hint = $table[$key] ?? null;
        if ($randomEvent && ! empty($table['event'])) {
            $hint .= ' · Evento: '.$table['event'];
        }

        return $hint;
    }

    private function answer(bool $yes, bool $exceptional): string
    {
        return ($exceptional ? 'Excepcional ' : '').($yes ? 'SIM' : 'NÃO');
    }

    /**
     * Evento Aleatório: foco do evento (d100) + sentido (Ação + Tema).
     *
     * @param  array  $threads  [{name, weight}]
     * @param  array  $npcs  [{name, weight}]
     */
    public function randomEvent(array $threads = [], array $npcs = []): array
    {
        $roll = $this->dice->d100();
        $focus = collect($this->m()['event_focus'])->first(fn ($f) => $roll >= $f['min'] && $roll <= $f['max']);

        $target = null;
        if (($focus['list'] ?? null) === 'thread') {
            $target = $this->pick(array_filter($threads, fn ($t) => empty($t['closed'])));
        } elseif (($focus['list'] ?? null) === 'npc') {
            $target = $this->pick($npcs);
        }

        $meaning = $this->meaning('acoes');

        return [
            'roll' => $roll,
            'focus' => $focus['name'],
            'hint' => $focus['hint'],
            'list' => $focus['list'] ?? null,
            'target' => $target,
            'targetNote' => (isset($focus['list']) && $focus['list'] !== 'new' && $target === null) ? 'Lista vazia: escolha o mais lógico ou trate como Contexto atual.' : null,
            'meaning' => $meaning,
        ];
    }

    /** Sorteia um item de uma lista com peso (peso 1–3: quanto maior, mais chance). */
    public function pick(array $list): ?string
    {
        $pool = [];
        foreach ($list as $item) {
            $name = is_array($item) ? ($item['name'] ?? '') : (string) $item;
            if (trim($name) === '') {
                continue;
            }
            $w = is_array($item) ? max(1, min(3, (int) ($item['weight'] ?? 1))) : 1;
            for ($i = 0; $i < $w; $i++) {
                $pool[] = $name;
            }
        }
        if (! $pool) {
            return null;
        }

        return $pool[$this->dice->roll(count($pool)) - 1];
    }

    /** Tabela de sentido: duas palavras (ex.: Ação + Tema). */
    public function meaning(string $table): array
    {
        $t = $this->m()['meaning'][$table] ?? throw new InvalidArgumentException("Tabela de sentido desconhecida: {$table}");
        $parts = [];
        foreach ($t['parts'] as $p) {
            $r = $this->dice->roll(count($p['words']));
            $parts[] = ['name' => $p['name'], 'roll' => $r, 'word' => $p['words'][$r - 1]];
        }

        return ['table' => $t['name'], 'parts' => $parts, 'text' => implode(' / ', array_column($parts, 'word'))];
    }

    /** Tabela de elementos (Locais, Objetos, Personagens...): 2 palavras (Mythic 2e, p. 49/87). */
    public function element(string $name, int $count = 2): array
    {
        $words = $this->m()['elements'][$name] ?? throw new InvalidArgumentException("Tabela desconhecida: {$name}");
        $total = count($words);
        $count = max(1, min($count, $total));
        $rolls = [];
        $picked = [];
        while (count($picked) < $count) {
            $r = $this->dice->roll($total);
            $w = $words[$r - 1];
            if (in_array($w, $picked, true) && $total > $count) {
                continue;
            }
            $rolls[] = $r;
            $picked[] = $w;
        }

        return [
            'table' => $name,
            'roll' => $rolls[0],
            'rolls' => $rolls,
            'words' => $picked,
            'text' => implode(' / ', $picked),
        ];
    }

    /**
     * Teste de Descoberta de Enredo (Thread Discovery Check — Mythic 2e, p. 137 & 219).
     * Rola 1d10 + progresso atual da trilha.
     */
    public function threadDiscovery(int $progress): array
    {
        $progress = max(0, $progress);
        $die = $this->dice->roll(10);
        $total = $die + $progress;
        $row = collect($this->m()['thread_discovery'])->first(fn ($r) => $total >= $r['min'] && $total <= $r['max']);

        return [
            'die' => $die,
            'progress' => $progress,
            'total' => $total,
            'label' => $row['label'],
            'delta' => $row['delta'],
            'flashpoint' => (bool) ($row['flashpoint'] ?? false),
            'hint' => $row['hint'],
            'meaning' => $this->meaning('acoes'),
        ];
    }

    /**
     * Teste de cena: d10 contra o Fator de Caos.
     * d10 > Caos: cena esperada. d10 <= Caos e ímpar: cena alterada. Par: interrompida (Evento Aleatório).
     */
    public function sceneCheck(int $chaos, array $threads = [], array $npcs = [], string $flavor = 'standard'): array
    {
        $chaos = $flavor === 'none' ? 5 : $this->clampChaos($chaos);
        $roll = $this->dice->roll(10);

        if ($roll > $chaos) {
            return ['roll' => $roll, 'chaos' => $chaos, 'type' => 'expected', 'label' => 'Cena esperada', 'adjustments' => [], 'event' => null];
        }
        if ($roll % 2 === 1) {
            return ['roll' => $roll, 'chaos' => $chaos, 'type' => 'altered', 'label' => 'Cena alterada', 'adjustments' => $this->sceneAdjustments(), 'event' => null];
        }

        return ['roll' => $roll, 'chaos' => $chaos, 'type' => 'interrupt', 'label' => 'Cena interrompida', 'adjustments' => [], 'event' => $this->randomEvent($threads, $npcs)];
    }

    /** Tabela de Ajuste de Cena (d10). 7–10: dois ajustes. */
    public function sceneAdjustments(): array
    {
        $table = $this->m()['scene_adjust'];
        $find = fn (int $r) => collect($table)->first(fn ($x) => $r >= $x['min'] && $r <= $x['max'])['text'];

        $r = $this->dice->roll(10);
        if ($r <= 6) {
            return [['roll' => $r, 'text' => $find($r)]];
        }
        $out = [];
        while (count($out) < 2) {
            $x = $this->dice->roll(6);
            $out[] = ['roll' => $x, 'text' => $find($x)];
        }

        return $out;
    }

    private function clampChaos(int $c): int
    {
        return max(1, min(9, $c));
    }
}

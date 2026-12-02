<?php

namespace App\Game;

use App\Support\GameData;
use InvalidArgumentException;

/**
 * Oráculo no estilo do Mythic Game Master Emulator (2ª edição).
 *
 * - Pergunta ao Destino (Tabela do Destino em d100, ou Teste do Destino em 2d10).
 * - Eventos Aleatórios (foco do evento + tabela de sentido).
 * - Tabelas de sentido (Ações, Descrições) e de elementos.
 * - Teste de cena (cena esperada, alterada ou interrompida).
 *
 * As listas de palavras e as probabilidades ficam em resources/data/mythic.json.
 */
class Mythic
{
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
     * Chance de "Sim" na Tabela do Destino (1–99).
     * Cada passo de chance e cada ponto de caos acima/abaixo de 5 move uma coluna na escala.
     */
    public function chance(string $odds, int $chaos): int
    {
        $steps = $this->m()['chart_steps'];
        $mid = intdiv(count($steps), 2);
        $i = $mid + $this->odds($odds)['shift'] + ($this->clampChaos($chaos) - 5);
        $i = max(0, min(count($steps) - 1, $i));

        return $steps[$i];
    }

    /** Tabela completa (linhas = chance, colunas = caos 1–9) para mostrar na tela. */
    public function chart(): array
    {
        $rows = [];
        foreach ($this->m()['odds'] as $o) {
            $cols = [];
            for ($cf = 1; $cf <= 9; $cf++) {
                $cols[] = $this->chance($o['key'], $cf);
            }
            $rows[] = ['name' => $o['name'], 'values' => $cols];
        }

        return $rows;
    }

    /**
     * Pergunta de sim ou não.
     *
     * @param  string  $method  "chart" (d100) ou "check" (2d10)
     */
    public function fate(string $odds, int $chaos, string $method = 'chart'): array
    {
        $chaos = $this->clampChaos($chaos);

        return $method === 'check' ? $this->fateCheck($odds, $chaos) : $this->fateChart($odds, $chaos);
    }

    private function fateChart(string $odds, int $chaos): array
    {
        $chance = $this->chance($odds, $chaos);
        $roll = $this->dice->d100();
        $yes = $roll <= $chance;
        $exYes = $roll <= intdiv($chance, 5);
        $exNo = $roll > 100 - intdiv(100 - $chance, 5);

        // Evento Aleatório: dezena e unidade iguais (11, 22 ... 99) e o dígito <= Caos.
        $digit = $roll % 10;
        $event = $roll < 100 && $roll > 10 && $roll % 11 === 0 && $digit <= $chaos;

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

    private function fateCheck(string $odds, int $chaos): array
    {
        $fc = $this->m()['fate_check'];
        $a = $this->dice->roll(10);
        $b = $this->dice->roll(10);
        $mod = $fc['odds'][$odds] + $fc['chaos'][(string) $chaos];
        $total = $a + $b + $mod;
        $yes = $total >= 11;
        $exceptional = $total >= 18 || $total <= 4;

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
            'randomEvent' => $a === $b && $a <= $chaos,
        ];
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
            // Lista vazia: o jogador escolhe o mais lógico (ou o foco vira "Contexto atual").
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

    /** Tabela de elementos (Locais, Objetos, Personagens...): uma palavra. */
    public function element(string $name): array
    {
        $words = $this->m()['elements'][$name] ?? throw new InvalidArgumentException("Tabela desconhecida: {$name}");
        $r = $this->dice->roll(count($words));

        return ['table' => $name, 'roll' => $r, 'text' => $words[$r - 1]];
    }

    /**
     * Teste de cena: d10 contra o Fator de Caos.
     * d10 > Caos: cena esperada. d10 <= Caos e ímpar: cena alterada. Par: interrompida (Evento Aleatório).
     */
    public function sceneCheck(int $chaos, array $threads = [], array $npcs = []): array
    {
        $chaos = $this->clampChaos($chaos);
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

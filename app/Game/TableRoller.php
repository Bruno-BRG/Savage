<?php

namespace App\Game;

use App\Support\GameData;
use InvalidArgumentException;

/**
 * Rola nas tabelas de resources/data/tables.json (Medo, Lesões, Reação...).
 */
class TableRoller
{
    public function __construct(private Dice $dice, private GameData $data, private ActionDeck $deck) {}

    public function find(string $key): array
    {
        foreach ($this->data->get('tables') as $t) {
            if ($t['key'] === $key) {
                return $t;
            }
        }
        throw new InvalidArgumentException("Tabela desconhecida: {$key}");
    }

    public function roll(string $key, int $mod = 0): array
    {
        $table = $this->find($key);

        if ($table['dice'] === 'card') {
            $state = $this->deck->newState();
            $card = $this->deck->draw($state);
            $suit = ActionDeck::suit($card);
            $row = collect($table['rows'])->firstWhere('suit', $suit) ?? $table['rows'][0];

            return ['table' => $table['name'], 'key' => $key, 'card' => ActionDeck::label($card), 'roll' => null, 'text' => $row['text'], 'sub' => null];
        }

        $roll = $this->sum($table['dice']) + ($table['modifier'] ? $mod : 0);
        $row = $this->match($table['rows'], $roll);
        $sub = null;
        if (isset($row['sub'])) {
            $sr = $this->sum($row['sub']['dice']);
            $sub = ['roll' => $sr, 'text' => $this->match($row['sub']['rows'], $sr)['text']];
        }

        return ['table' => $table['name'], 'key' => $key, 'card' => null, 'roll' => $roll, 'modifier' => $mod, 'text' => $row['text'], 'sub' => $sub];
    }

    /** "2d6" -> soma simples (tabelas não explodem). */
    private function sum(string $dice): int
    {
        return $this->dice->expression($dice, false)['total'];
    }

    private function match(array $rows, int $roll): array
    {
        $first = $rows[0];
        $last = end($rows);
        if ($roll < $first['min']) {
            return $first;
        }
        if ($roll > $last['max']) {
            return $last;
        }
        foreach ($rows as $r) {
            if ($roll >= $r['min'] && $roll <= $r['max']) {
                return $r;
            }
        }

        return $last;
    }
}

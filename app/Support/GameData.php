<?php

namespace App\Support;

use RuntimeException;

/**
 * Lê as tabelas do jogo em resources/data/*.json.
 *
 * Para mudar uma regra, uma vantagem ou uma tabela, edite o JSON. Não é preciso mexer no código.
 * Os arquivos são lidos uma vez por requisição.
 */
class GameData
{
    /** @var array<string, mixed> */
    private array $cache = [];

    public function __construct(private string $path) {}

    public function get(string $name): array
    {
        if (! isset($this->cache[$name])) {
            $file = $this->path.DIRECTORY_SEPARATOR.$name.'.json';
            if (! is_file($file)) {
                throw new RuntimeException("Arquivo de dados não encontrado: {$name}.json");
            }
            $this->cache[$name] = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        }

        return $this->cache[$name];
    }

    /** Tudo o que a interface precisa, num único objeto (vai para o JavaScript). */
    public function forClient(): array
    {
        $out = [];
        foreach (['attributes', 'skills', 'hindrances', 'edges', 'races', 'arcane', 'powers', 'gear', 'tables', 'rules', 'bestiary'] as $n) {
            $out[$n] = $this->get($n);
        }
        $m = $this->get('mythic');
        $out['mythic'] = [
            'odds' => $m['odds'],
            'chart_steps' => $m['chart_steps'],
            'fate_check' => $m['fate_check'],
            'chaos_flavors' => $m['chaos_flavors'] ?? [],
            'event_focus' => $m['event_focus'],
            'scene_adjust' => $m['scene_adjust'],
            'thread_discovery' => $m['thread_discovery'] ?? [],
            'npc_behavior' => $m['npc_behavior'] ?? [],
            'npc_statistics' => $m['npc_statistics'] ?? [],
            'meaning' => array_map(fn ($t) => $t['name'], $m['meaning']),
            'meaning_tables' => $m['meaning'],
            'elements' => array_keys($m['elements']),
            'element_tables' => $m['elements'],
        ];

        return $out;
    }
}

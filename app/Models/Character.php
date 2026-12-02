<?php

namespace App\Models;

use App\Support\GameData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Character extends Model
{
    protected $fillable = ['campaign_id', 'name', 'data'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * Ficha em branco. Passos de dado: 1 = d4, 2 = d6, 3 = d8, 4 = d10, 5 = d12, 6 = d12+1...
     * Perícias com passo 0 não foram compradas (rolam d4-2).
     */
    public static function blank(string $name = 'Novo herói'): array
    {
        $skills = [];
        foreach (app(GameData::class)->get('skills') as $s) {
            $skills[] = ['name' => $s['name'], 'attr' => $s['attr'], 'step' => $s['core'] ? 1 : 0, 'core' => $s['core']];
        }

        return [
            'name' => $name,
            'concept' => '',
            'player' => '',
            'race' => 'Humano',
            'wildcard' => true,
            'attributes' => ['agi' => 1, 'ast' => 1, 'esp' => 1, 'for' => 1, 'vig' => 1],
            'skills' => $skills,
            'hindrances' => [],              // [{name, type, note}]
            'hindranceSpend' => ['attr' => 0, 'edge' => 0, 'skill' => 0, 'money' => 0],
            'edges' => [],                   // [{name, note, free}]
            'arcane' => ['type' => '', 'ppMax' => 0, 'ppCur' => 0],
            'powers' => [],                  // [{name, pp, range, duration, trapping}]
            'advances' => [],                // [{text}]
            'wounds' => 0,
            'fatigue' => 0,
            'shaken' => false,
            'stunned' => false,
            'incapacitated' => false,
            'bennies' => 3,
            'conviction' => 0,
            'weapons' => [],                 // [{name, damage, range, ap, rof, shots, minStr, notes, weight}]
            'armor' => [],                   // [{name, armor, location, minStr, weight, worn}]
            'shield' => null,                // {name, parry, cover}
            'gear' => [],                    // [{name, qty, weight, notes}]
            'money' => 500,
            'mods' => ['pace' => 0, 'parry' => 0, 'toughness' => 0, 'size' => 0, 'run' => 0],
            'background' => '',
            'notes' => '',
        ];
    }
}

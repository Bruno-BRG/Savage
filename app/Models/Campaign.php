<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    protected $fillable = ['name', 'setting', 'chaos_factor', 'chaos_flavor', 'scene', 'scene_title', 'threads', 'npcs', 'keyed_scenes', 'combat', 'notes'];

    protected $attributes = [
        'chaos_factor' => 5,
        'chaos_flavor' => 'standard',
        'scene' => 1,
    ];

    protected function casts(): array
    {
        return [
            'threads' => 'array',
            'npcs' => 'array',
            'keyed_scenes' => 'array',
            'combat' => 'array',
            'chaos_factor' => 'integer',
            'scene' => 'integer',
        ];
    }

    public function characters(): HasMany
    {
        return $this->hasMany(Character::class);
    }

    public function journal(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    /** Escreve uma entrada no diário na cena atual. */
    public function log(string $kind, ?string $title, ?string $body = null, ?array $data = null): JournalEntry
    {
        return $this->journal()->create([
            'kind' => $kind,
            'scene' => $this->scene,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);
    }

    /** Muda o fator de caos sem sair do intervalo 1–9. */
    public function shiftChaos(int $delta): int
    {
        $this->chaos_factor = max(1, min(9, $this->chaos_factor + $delta));

        return $this->chaos_factor;
    }
}

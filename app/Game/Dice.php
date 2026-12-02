<?php

namespace App\Game;

use Closure;
use InvalidArgumentException;

/**
 * Dados. Todos os sorteios do site passam por aqui.
 *
 * Nos testes, passe um gerador fixo: new Dice(fn (int $sides) => 6).
 */
class Dice
{
    /** Teto de explosões seguidas, para nunca travar. */
    public const MAX_EXPLODE = 30;

    public function __construct(private ?Closure $rng = null) {}

    /** Um dado de N lados: 1..N. */
    public function roll(int $sides): int
    {
        if ($sides < 1) {
            throw new InvalidArgumentException('Dado precisa de pelo menos 1 lado.');
        }

        return $this->rng ? ($this->rng)($sides) : random_int(1, $sides);
    }

    /** Dado que explode (Ás): no valor máximo, role de novo e some. */
    public function exploding(int $sides): array
    {
        $rolls = [];
        do {
            $r = $this->roll($sides);
            $rolls[] = $r;
        } while ($sides > 1 && $r === $sides && count($rolls) < self::MAX_EXPLODE);

        return ['sides' => $sides, 'rolls' => $rolls, 'total' => array_sum($rolls), 'aced' => count($rolls) > 1];
    }

    /** d100 de 1 a 100. */
    public function d100(): int
    {
        return $this->roll(100);
    }

    /**
     * Rola uma expressão como "2d6+1", "d8+d6", "For+d6" ou "3d6-2".
     * "For" (Força) é trocado pelo dado em $strength (ex.: "d8" ou "d12+1").
     * Em Savage Worlds o dano explode; passe $explode = false para somas simples.
     */
    public function expression(string $expr, bool $explode = true, ?string $strength = null): array
    {
        $src = trim($expr);
        $e = mb_strtolower(str_replace([' ', '−', '–'], ['', '-', '-'], $src));
        if ($strength !== null) {
            $e = preg_replace('/\b(for|str)\b/u', '('.mb_strtolower($strength).')', $e);
        }
        $e = str_replace(['(', ')'], '', $e);
        if ($e === '' || ! preg_match('/^[+-]?(\d*d\d+|\d+)([+-](\d*d\d+|\d+))*$/', $e)) {
            throw new InvalidArgumentException("Expressão inválida: {$src}");
        }

        preg_match_all('/([+-]?)(\d*d\d+|\d+)/', $e, $m, PREG_SET_ORDER);
        $parts = [];
        $mod = 0;
        $total = 0;
        foreach ($m as [$all, $sign, $tok]) {
            $s = $sign === '-' ? -1 : 1;
            if (str_contains($tok, 'd')) {
                [$n, $sides] = explode('d', $tok);
                $n = $n === '' ? 1 : min((int) $n, 100);
                for ($i = 0; $i < $n; $i++) {
                    $r = $explode ? $this->exploding((int) $sides) : ['sides' => (int) $sides, 'rolls' => [$this->roll((int) $sides)], 'aced' => false];
                    $r['total'] = array_sum($r['rolls']) * $s;
                    $parts[] = $r;
                    $total += $r['total'];
                }
            } else {
                $mod += $s * (int) $tok;
                $total += $s * (int) $tok;
            }
        }

        return ['expression' => $src, 'parts' => $parts, 'modifier' => $mod, 'total' => $total];
    }

    /** Converte "d8" -> 8, "d12+1" -> [12, 1]. */
    public static function parseDie(string $die): array
    {
        if (! preg_match('/^d(\d+)\s*([+-]\s*\d+)?$/i', trim($die), $m)) {
            throw new InvalidArgumentException("Dado inválido: {$die}");
        }

        return [(int) $m[1], isset($m[2]) ? (int) str_replace(' ', '', $m[2]) : 0];
    }
}

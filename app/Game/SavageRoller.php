<?php

namespace App\Game;

/**
 * Regras de rolagem de Savage Worlds (Edição Aventura).
 */
class SavageRoller
{
    public const TARGET = 4;

    public function __construct(private Dice $dice) {}

    /**
     * Rolagem de Característica.
     *
     * @param  int  $die  lados do dado (4, 6, 8, 10, 12)
     * @param  int  $mod  modificador total (bônus do dado, ferimentos, situação)
     * @param  bool  $wild  Carta Selvagem rola também o Dado Selvagem
     * @param  int  $target  dificuldade (4 por padrão, ou o Aparar do alvo)
     */
    public function trait(int $die, int $mod = 0, bool $wild = true, int $wildDie = 6, int $target = self::TARGET): array
    {
        $traitRoll = $this->dice->exploding($die);
        $wildRoll = $wild ? $this->dice->exploding($wildDie) : null;

        $traitTotal = $traitRoll['total'] + $mod;
        $wildTotal = $wildRoll ? $wildRoll['total'] + $mod : null;
        $best = $wildRoll ? max($traitTotal, $wildTotal) : $traitTotal;

        // Falha Crítica: Carta Selvagem com 1 no dado e 1 no Dado Selvagem.
        // Extra com 1 natural: rola um d6; com 1, é Falha Crítica.
        $critical = false;
        $extraCheck = null;
        if ($wildRoll) {
            $critical = $traitRoll['rolls'][0] === 1 && $wildRoll['rolls'][0] === 1;
        } elseif ($traitRoll['rolls'][0] === 1) {
            $extraCheck = $this->dice->roll(6);
            $critical = $extraCheck === 1;
        }

        $success = ! $critical && $best >= $target;
        $raises = $success ? intdiv($best - $target, 4) : 0;

        return [
            'die' => $die,
            'modifier' => $mod,
            'target' => $target,
            'trait' => $traitRoll,
            'wild' => $wildRoll,
            'extraCheck' => $extraCheck,
            'total' => $best,
            'critical' => $critical,
            'success' => $success,
            'raises' => $raises,
            'outcome' => self::outcomeText($critical, $success, $raises),
        ];
    }

    public static function outcomeText(bool $critical, bool $success, int $raises): string
    {
        if ($critical) {
            return 'Falha Crítica';
        }
        if (! $success) {
            return 'Falha';
        }

        return match ($raises) {
            0 => 'Sucesso',
            1 => 'Sucesso com ampliação',
            default => "Sucesso com {$raises} ampliações",
        };
    }

    /**
     * Rolagem de dano. Com $raise, soma +1d6 (ampliação no ataque).
     * Com $toughness, diz o efeito: Abalado ou quantos Ferimentos.
     */
    public function damage(string $expr, ?string $strength = null, bool $raise = false, ?int $toughness = null, int $ap = 0, int $armor = 0): array
    {
        $roll = $this->dice->expression($expr, true, $strength);
        $bonus = null;
        if ($raise) {
            $bonus = $this->dice->exploding(6);
            $roll['total'] += $bonus['total'];
        }

        $effect = null;
        if ($toughness !== null) {
            $effectiveTough = $toughness - min($ap, $armor);
            $effect = self::damageEffect($roll['total'], $effectiveTough);
            $effect['toughness'] = $effectiveTough;
        }

        return ['roll' => $roll, 'raiseBonus' => $bonus, 'total' => $roll['total'], 'effect' => $effect];
    }

    /** Dano contra Resistência: < R nada; >= R Abalado; cada 4 acima = 1 Ferimento. */
    public static function damageEffect(int $damage, int $toughness): array
    {
        if ($damage < $toughness) {
            return ['shaken' => false, 'wounds' => 0, 'text' => 'Sem efeito'];
        }
        $wounds = intdiv($damage - $toughness, 4);
        if ($wounds === 0) {
            return ['shaken' => true, 'wounds' => 0, 'text' => 'Abalado'];
        }

        return ['shaken' => true, 'wounds' => $wounds, 'text' => $wounds === 1 ? '1 Ferimento' : "{$wounds} Ferimentos"];
    }
}

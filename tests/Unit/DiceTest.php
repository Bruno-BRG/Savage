<?php

namespace Tests\Unit;

use App\Game\Dice;
use App\Game\SavageRoller;
use PHPUnit\Framework\TestCase;

class DiceTest extends TestCase
{
    /** Gerador que devolve os valores da fila, em ordem. */
    private function seq(array $values): Dice
    {
        return new Dice(function (int $sides) use (&$values) {
            return array_shift($values) ?? 1;
        });
    }

    public function test_exploding_die_rolls_again_on_max(): void
    {
        $r = $this->seq([6, 6, 2])->exploding(6);
        $this->assertSame([6, 6, 2], $r['rolls']);
        $this->assertSame(14, $r['total']);
        $this->assertTrue($r['aced']);
    }

    public function test_expression_with_strength(): void
    {
        $r = $this->seq([5, 3])->expression('For+d6', true, 'd8');
        $this->assertSame(8, $r['total']);
        $this->assertCount(2, $r['parts']);
    }

    public function test_expression_modifier_and_negative(): void
    {
        $this->assertSame(7, $this->seq([3, 6])->expression('2d6-2', false)['total']);
        $this->assertSame(4, $this->seq([1])->expression('d12+1+2', false)['total']);
    }

    public function test_invalid_expression_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Dice)->expression('2d6+abc');
    }

    public function test_trait_roll_takes_best_and_counts_raises(): void
    {
        // dado d8 = 3, Dado Selvagem = 6 explode para 6+5 = 11, +1 mod = 12 → 2 ampliações
        $r = (new SavageRoller($this->seq([3, 6, 5])))->trait(8, 1);
        $this->assertSame(12, $r['total']);
        $this->assertTrue($r['success']);
        $this->assertSame(2, $r['raises']);
    }

    public function test_critical_failure_on_double_one(): void
    {
        $r = (new SavageRoller($this->seq([1, 1])))->trait(10, 5);
        $this->assertTrue($r['critical']);
        $this->assertFalse($r['success']);
        $this->assertSame('Falha Crítica', $r['outcome']);
    }

    public function test_damage_effect(): void
    {
        $this->assertSame('Sem efeito', SavageRoller::damageEffect(5, 6)['text']);
        $this->assertSame('Abalado', SavageRoller::damageEffect(6, 6)['text']);
        $this->assertSame('1 Ferimento', SavageRoller::damageEffect(10, 6)['text']);
        $this->assertSame(3, SavageRoller::damageEffect(18, 6)['wounds']);
    }

    public function test_damage_with_ap_ignores_armor(): void
    {
        // 2d6 = 4+4 = 8; Resistência 9 com 2 de armadura e PA 2 → 7 → 1 Ferimento? 8-7=1 → Abalado
        $r = (new SavageRoller($this->seq([4, 4])))->damage('2d6', null, false, 9, 2, 2);
        $this->assertSame(7, $r['effect']['toughness']);
        $this->assertSame('Abalado', $r['effect']['text']);
    }
}

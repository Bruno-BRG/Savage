<?php

namespace Tests\Unit;

use App\Game\ActionDeck;
use App\Game\Dice;
use App\Game\Mythic;
use App\Support\GameData;
use PHPUnit\Framework\TestCase;

class MythicTest extends TestCase
{
    private function mythic(array $values = []): Mythic
    {
        $dice = new Dice(function (int $sides) use (&$values) {
            return array_shift($values) ?? 1;
        });

        return new Mythic($dice, new GameData(__DIR__.'/../../resources/data'));
    }

    public function test_fate_chart_values(): void
    {
        $m = $this->mythic();
        $this->assertSame(50, $m->chance('50_50', 5));
        $this->assertSame(90, $m->chance('certo', 5));
        $this->assertSame(10, $m->chance('impossivel', 5));
        $this->assertSame(99, $m->chance('certo', 9));
        $this->assertSame(1, $m->chance('impossivel', 1));
        $this->assertSame(10, $m->chance('50_50', 1));
        $this->assertSame(90, $m->chance('50_50', 9));
    }

    public function test_fate_yes_and_exceptional(): void
    {
        $r = $this->mythic([10])->fate('50_50', 5);
        $this->assertTrue($r['yes']);
        $this->assertTrue($r['exceptional']);
        $this->assertSame('Excepcional SIM', $r['answer']);

        $r = $this->mythic([95])->fate('50_50', 5);
        $this->assertFalse($r['yes']);
        $this->assertTrue($r['exceptional']);
    }

    public function test_random_event_on_doubles_within_chaos(): void
    {
        $this->assertTrue($this->mythic([44])->fate('50_50', 5)['randomEvent']);
        $this->assertFalse($this->mythic([66])->fate('50_50', 5)['randomEvent']);
        $this->assertFalse($this->mythic([45])->fate('50_50', 9)['randomEvent']);
    }

    public function test_fate_check_2d10(): void
    {
        // 9 + 9 + 0 (50/50) + 0 (caos 5) = 18 → Sim excepcional, dados iguais 9 > caos 5 → sem evento
        $r = $this->mythic([9, 9])->fate('50_50', 5, 'check');
        $this->assertSame(18, $r['roll']);
        $this->assertSame('Excepcional SIM', $r['answer']);
        $this->assertFalse($r['randomEvent']);
    }

    public function test_scene_check(): void
    {
        $this->assertSame('expected', $this->mythic([7])->sceneCheck(5)['type']);
        $this->assertSame('altered', $this->mythic([3, 2])->sceneCheck(5)['type']);
        $this->assertSame('interrupt', $this->mythic([4])->sceneCheck(5)['type']);
    }

    public function test_pick_uses_weight(): void
    {
        $m = $this->mythic([3]);
        // pool: A, B, B → posição 3 = B
        $this->assertSame('B', $m->pick([['name' => 'A', 'weight' => 1], ['name' => 'B', 'weight' => 2]]));
        $this->assertNull($m->pick([]));
    }

    public function test_meaning_has_two_words(): void
    {
        $r = $this->mythic([1, 100])->meaning('acoes');
        $this->assertCount(2, $r['parts']);
        $this->assertStringContainsString(' / ', $r['text']);
    }

    public function test_fate_chart_extremes_match_mythic_2e(): void
    {
        // 99%: Sim Excepcional = 1–20, Não Excepcional = impossível (X)
        $r20 = $this->mythic([20])->fate('certo', 9);
        $this->assertTrue($r20['yes']);
        $this->assertTrue($r20['exceptional']);

        $r100 = $this->mythic([100])->fate('certo', 9);
        $this->assertFalse($r100['yes']);
        $this->assertFalse($r100['exceptional']);

        // 1%: Sim Excepcional = impossível (X), Não Excepcional = 81–100
        $r1 = $this->mythic([1])->fate('impossivel', 1);
        $this->assertTrue($r1['yes']);
        $this->assertFalse($r1['exceptional']);

        $r81 = $this->mythic([81])->fate('impossivel', 1);
        $this->assertFalse($r81['yes']);
        $this->assertTrue($r81['exceptional']);
    }

    public function test_chaos_flavors_and_thread_discovery(): void
    {
        $m = $this->mythic([5, 1, 2]);
        $this->assertSame(25, $m->chance('50_50', 1, 'mid'));
        $this->assertSame(35, $m->chance('50_50', 1, 'low'));
        $this->assertSame(50, $m->chance('50_50', 9, 'none'));

        // 1d10 (5) + progresso (5) = 10 → Flashpoint +2
        $d = $m->threadDiscovery(5);
        $this->assertSame(10, $d['total']);
        $this->assertSame(2, $d['delta']);
        $this->assertTrue($d['flashpoint']);

        // Elemento rola 2 palavras distintas
        $el = $this->mythic([1, 2])->element('Ações de Combate');
        $this->assertCount(2, $el['words']);
        $this->assertStringContainsString(' / ', $el['text']);
    }

    public function test_action_deck_order_and_joker(): void
    {
        $this->assertGreaterThan(ActionDeck::value('A♣'), ActionDeck::value('JK-R'));
        $this->assertGreaterThan(ActionDeck::value('K♠'), ActionDeck::value('A♣'));
        $this->assertGreaterThan(ActionDeck::value('5♥'), ActionDeck::value('5♠'));
        $this->assertCount(54, ActionDeck::fullDeck());

        $deck = new ActionDeck(new Dice);
        [$state, $order] = $deck->deal($deck->newState(), [['name' => 'A'], ['name' => 'B'], ['name' => 'C']]);
        $this->assertCount(51, $state['pile']);
        $this->assertGreaterThanOrEqual(ActionDeck::value($order[1]['card']), ActionDeck::value($order[0]['card']));
    }
}

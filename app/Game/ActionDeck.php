<?php

namespace App\Game;

/**
 * Baralho de Ação: 52 cartas + 2 Curingas.
 * Ordem: Ás > Rei > ... > 2. Empate: Espadas > Copas > Ouros > Paus.
 * Quando sai um Curinga, o baralho é embaralhado no fim da rodada.
 */
class ActionDeck
{
    public const RANKS = ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'];

    public const SUITS = ['♣', '♦', '♥', '♠'];   // do menor para o maior

    public function __construct(private Dice $dice) {}

    public static function fullDeck(): array
    {
        $cards = [];
        foreach (self::RANKS as $r) {
            foreach (self::SUITS as $s) {
                $cards[] = $r.$s;
            }
        }
        $cards[] = 'JK-R';
        $cards[] = 'JK-B';

        return $cards;
    }

    public function shuffle(array $cards): array
    {
        // Fisher–Yates com o gerador de Dice (assim os testes ficam previsíveis).
        for ($i = count($cards) - 1; $i > 0; $i--) {
            $j = $this->dice->roll($i + 1) - 1;
            [$cards[$i], $cards[$j]] = [$cards[$j], $cards[$i]];
        }

        return $cards;
    }

    public function newState(): array
    {
        return ['pile' => $this->shuffle(self::fullDeck()), 'shuffleNext' => false];
    }

    /** Tira uma carta. Se o monte acabar, embaralha um baralho novo. */
    public function draw(array &$state): string
    {
        if (empty($state['pile'])) {
            $state = $this->newState();
        }
        $card = array_shift($state['pile']);
        if (self::isJoker($card)) {
            $state['shuffleNext'] = true;
        }

        return $card;
    }

    public static function isJoker(string $card): bool
    {
        return str_starts_with($card, 'JK');
    }

    /** Valor para ordenar a iniciativa (maior age primeiro). */
    public static function value(string $card): int
    {
        if (self::isJoker($card)) {
            return 1000;
        }
        $suit = mb_substr($card, -1);
        $rank = mb_substr($card, 0, -1);

        return array_search($rank, self::RANKS, true) * 4 + array_search($suit, self::SUITS, true);
    }

    public static function suit(string $card): string
    {
        return self::isJoker($card) ? '🃏' : mb_substr($card, -1);
    }

    public static function label(string $card): string
    {
        return self::isJoker($card) ? 'Curinga' : $card;
    }

    /**
     * Distribui cartas para a rodada.
     * Cada combatente pode ter: draws (Focado: 2 ou 3 cartas, fica com a melhor),
     * quick (Rápido: descarta 5 ou menos), hesitant (Hesitante: 2 cartas, fica com a pior, salvo Curinga).
     */
    public function deal(array $state, array $combatants): array
    {
        if (! empty($state['shuffleNext'])) {
            $state = $this->newState();
        }
        foreach ($combatants as &$c) {
            $draws = max(1, (int) ($c['draws'] ?? 1));
            $hesitant = ! empty($c['hesitant']);
            if ($hesitant) {
                $draws = max($draws, 2);
            }
            $hand = [];
            for ($i = 0; $i < $draws; $i++) {
                $hand[] = $this->draw($state);
            }
            usort($hand, fn ($a, $b) => self::value($b) <=> self::value($a));
            $joker = array_values(array_filter($hand, [self::class, 'isJoker']));
            $card = $joker[0] ?? ($hesitant ? end($hand) : $hand[0]);
            if (! empty($c['quick'])) {
                while (! self::isJoker($card) && self::value($card) < 16) { // 16 = primeiro "6"
                    $card = $this->draw($state);
                    $hand[] = $card;
                }
            }
            $c['card'] = $card;
            $c['hand'] = $hand;
        }
        unset($c);
        usort($combatants, fn ($a, $b) => self::value($b['card']) <=> self::value($a['card']));

        return [$state, $combatants];
    }
}

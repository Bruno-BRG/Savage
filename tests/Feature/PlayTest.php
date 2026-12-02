<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Character;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_load(): void
    {
        $this->get('/')->assertOk()->assertSee('Mesa solo');
        $this->get('/guia')->assertOk()->assertSee('Tabela do Destino');
    }

    public function test_create_character_and_campaign_and_play(): void
    {
        $this->post('/personagens', ['name' => 'Rosa'])->assertRedirect();
        $hero = Character::first();
        $this->assertSame('Rosa', $hero->data['name']);
        $this->get("/personagens/{$hero->id}")->assertOk();

        $this->post('/campanhas', ['name' => 'Mina', 'character_id' => $hero->id])->assertRedirect();
        $c = Campaign::first();
        $this->assertSame($c->id, $hero->fresh()->campaign_id);
        $this->get("/campanhas/{$c->id}")->assertOk()->assertSee('Fator de Caos');

        $this->postJson("/campanhas/{$c->id}/mesa/destino", ['question' => 'Chove?', 'odds' => 'provavel'])
            ->assertOk()->assertJsonPath('entries.0.kind', 'fate');
        $this->postJson("/campanhas/{$c->id}/mesa/evento")->assertOk()->assertJsonStructure(['result' => ['focus', 'meaning']]);
        $this->postJson("/campanhas/{$c->id}/mesa/sentido", ['table' => 'Locais', 'kind' => 'element'])->assertOk();
        $this->postJson("/campanhas/{$c->id}/mesa/cena", ['title' => 'A mina'])->assertOk()->assertJsonPath('campaign.scene', 2);
        $this->postJson("/campanhas/{$c->id}/mesa/fim-de-cena", ['in_control' => false])->assertOk()->assertJsonPath('campaign.chaos_factor', 6);
        $this->postJson("/campanhas/{$c->id}/mesa/caracteristica", ['die' => 8, 'mod' => 1])->assertOk()->assertJsonStructure(['result' => ['total', 'outcome']]);
        $this->postJson("/campanhas/{$c->id}/mesa/dano", ['expr' => 'For+d6', 'strength' => 'd8', 'toughness' => 5])->assertOk();
        $this->postJson("/campanhas/{$c->id}/mesa/tabela", ['key' => 'lesoes'])->assertOk();
        $this->postJson("/campanhas/{$c->id}/mesa/tabela", ['key' => 'interludio'])->assertOk()->assertJsonPath('result.roll', null);
        $this->postJson("/campanhas/{$c->id}/mesa/cartas", ['combatants' => [['name' => 'Rosa', 'parry' => 6], ['name' => 'Orc']]])
            ->assertOk()->assertJsonPath('result.combat.round', 1)->assertJsonCount(2, 'result.combat.combatants');
        $this->assertSame(6, collect($c->fresh()->combat['combatants'])->firstWhere('name', 'Rosa')['parry']);
        $this->postJson("/campanhas/{$c->id}/mesa/nota", ['body' => 'Uma nota.'])->assertOk();

        $this->assertGreaterThanOrEqual(11, $c->journal()->count());
        $this->get("/campanhas/{$c->id}/exportar")->assertOk();
        $this->get("/campanhas/{$c->id}/diario.md")->assertOk();
    }

    public function test_rolls_without_campaign_are_not_logged(): void
    {
        $this->postJson('/rolar/caracteristica', ['die' => 6])->assertOk();
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_bad_input_is_rejected(): void
    {
        $c = Campaign::create(['name' => 'X']);
        $this->postJson("/campanhas/{$c->id}/mesa/dano", ['expr' => 'rm -rf'])->assertStatus(422);
        $this->postJson("/campanhas/{$c->id}/mesa/caracteristica", ['die' => 7])->assertStatus(422);
        $this->postJson("/campanhas/{$c->id}/mesa/destino", ['odds' => 'xyz'])->assertStatus(422);
    }

    public function test_character_save_merges_with_blank(): void
    {
        $hero = Character::create(['name' => 'A', 'data' => Character::blank('A')]);
        $this->putJson("/personagens/{$hero->id}", ['data' => ['name' => 'Novo nome', 'wounds' => 2]])->assertOk();
        $hero->refresh();
        $this->assertSame('Novo nome', $hero->name);
        $this->assertSame(2, $hero->data['wounds']);
        $this->assertArrayHasKey('skills', $hero->data);
    }
}

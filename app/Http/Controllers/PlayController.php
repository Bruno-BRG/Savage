<?php

namespace App\Http\Controllers;

use App\Game\ActionDeck;
use App\Game\Dice;
use App\Game\Mythic;
use App\Game\SavageRoller;
use App\Game\TableRoller;
use App\Models\Campaign;
use App\Models\JournalEntry;
use App\Support\GameData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Ações da mesa: cada uma rola no servidor, grava no diário e devolve JSON.
 */
class PlayController extends Controller
{
    public function __construct(
        private Mythic $mythic,
        private SavageRoller $savage,
        private TableRoller $tables,
        private ActionDeck $deck,
        private Dice $dice,
    ) {}

    /* ---------------- Mythic ---------------- */

    public function fate(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'question' => 'nullable|string|max:500',
            'odds' => ['required', 'string', Rule::in(array_column(app(GameData::class)->get('mythic')['odds'], 'key'))],
            'method' => 'in:chart,check',
            'context' => 'nullable|string|in:normal,npc_behavior,npc_stats',
        ]);
        $flavor = $campaign->chaos_flavor ?: 'standard';
        $context = $data['context'] ?? 'normal';
        $r = $this->mythic->fate($data['odds'], $campaign->chaos_factor, $data['method'] ?? 'chart', $flavor, $context);

        $body = $r['method'] === 'chart'
            ? "{$r['odds']} · Caos {$r['chaos']} · chance {$r['chance']}% · d100 = {$r['roll']}"
            : "{$r['odds']} · Caos {$r['chaos']} · 2d10 ({$r['dice'][0]}+{$r['dice'][1]}) ".sprintf('%+d', $r['modifier'])." = {$r['roll']}";
        if (! empty($r['contextHint'])) {
            $body .= "\n".$r['contextHint'];
        }

        $entries = [$this->record($campaign, 'fate', ($data['question'] ?? '') ?: 'Pergunta ao Destino', $body, $r + ['question' => $data['question'] ?? null])];

        if ($r['randomEvent']) {
            $entries[] = $this->logEvent($campaign, $this->mythic->randomEvent($campaign->threads ?? [], $campaign->npcs ?? []), 'Evento Aleatório (dados iguais)');
        }

        return $this->reply($entries, $campaign, $r);
    }

    public function event(Campaign $campaign)
    {
        $e = $this->mythic->randomEvent($campaign->threads ?? [], $campaign->npcs ?? []);

        return $this->reply([$this->logEvent($campaign, $e, 'Evento Aleatório')], $campaign, $e);
    }

    private function logEvent(Campaign $campaign, array $e, string $title): JournalEntry
    {
        $lines = ["Foco ({$e['roll']}): {$e['focus']}".($e['target'] ? " → {$e['target']}" : '')];
        $lines[] = "Sentido: {$e['meaning']['text']}";
        if ($e['targetNote']) {
            $lines[] = $e['targetNote'];
        }

        return $this->record($campaign, 'event', $title, implode("\n", $lines), $e);
    }

    public function meaning(Request $request, Campaign $campaign)
    {
        $data = $request->validate(['table' => 'required|string', 'kind' => 'in:meaning,element']);
        try {
            $r = ($data['kind'] ?? 'meaning') === 'element'
                ? $this->mythic->element($data['table'])
                : $this->mythic->meaning($data['table']);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        return $this->reply([$this->record($campaign, 'meaning', $r['table'], $r['text'], $r)], $campaign, $r);
    }

    /** Começa uma cena nova: testa a cena esperada contra o Caos, ou avança manualmente (dados físicos). */
    public function scene(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:2000',
            'manual' => 'boolean',
        ]);
        $campaign->scene += 1;
        $campaign->scene_title = $data['title'] ?? null;
        $campaign->save();

        if (! empty($data['manual'])) {
            $body = ($data['title'] ?? '') ?: 'Nova cena iniciada.';

            return $this->reply([$this->record($campaign, 'scene', "Cena {$campaign->scene}", $body)], $campaign, ['manual' => true, 'scene' => $campaign->scene]);
        }

        $flavor = $campaign->chaos_flavor ?: 'standard';
        $r = $this->mythic->sceneCheck($campaign->chaos_factor, $campaign->threads ?? [], $campaign->npcs ?? [], $flavor);
        $lines = [($data['title'] ?? '') ? "Cena esperada: {$data['title']}" : 'Cena esperada: (não descrita)'];
        $lines[] = "d10 = {$r['roll']} contra Caos {$r['chaos']} → {$r['label']}";
        foreach ($r['adjustments'] as $a) {
            $lines[] = "Ajuste: {$a['text']}";
        }
        if ($r['event']) {
            $lines[] = "Evento: {$r['event']['focus']}".($r['event']['target'] ? " → {$r['event']['target']}" : '')." · {$r['event']['meaning']['text']}";
        }

        return $this->reply([$this->record($campaign, 'scene', "Cena {$campaign->scene}", implode("\n", $lines), $r)], $campaign, $r);
    }

    /** Fim de cena: o herói esteve no controle? Caos -1. Senão, Caos +1. (Em Sem Caos, mantém 5.) */
    public function endScene(Request $request, Campaign $campaign)
    {
        $data = $request->validate(['in_control' => 'required|boolean', 'summary' => 'nullable|string|max:5000']);
        $before = $campaign->chaos_factor;
        if (($campaign->chaos_flavor ?: 'standard') !== 'none') {
            $campaign->shiftChaos($data['in_control'] ? -1 : 1);
            $campaign->save();
        }

        $body = ($data['summary'] ?? '') ? $data['summary']."\n" : '';
        $body .= ($data['in_control'] ? 'O herói esteve no controle.' : 'A cena fugiu do controle.');
        $body .= ($campaign->chaos_flavor === 'none')
            ? ' (Modo Sem Caos: Caos permanece 5.)'
            : " Caos {$before} → {$campaign->chaos_factor}.";

        return $this->reply([$this->record($campaign, 'chaos', "Fim da cena {$campaign->scene}", $body)], $campaign, ['chaos' => $campaign->chaos_factor]);
    }

    /** Teste de Descoberta de Enredo (Thread Discovery Check: 1d10 + progresso atual). */
    public function threadDiscovery(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'thread' => 'nullable|string|max:200',
            'progress' => 'required|integer|min:0|max:30',
        ]);
        $r = $this->mythic->threadDiscovery($data['progress']);
        $title = 'Descoberta'.(! empty($data['thread']) ? ': '.$data['thread'] : '');
        $body = "1d10 ({$r['die']}) + Progresso ({$r['progress']}) = {$r['total']} → {$r['label']}\n{$r['hint']}\nSentido: {$r['meaning']['text']}";

        return $this->reply([$this->record($campaign, 'event', $title, $body, $r)], $campaign, $r);
    }

    /* ---------------- Savage Worlds ---------------- */

    public function trait(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'label' => 'nullable|string|max:120',
            'die' => 'required|integer|in:4,6,8,10,12',
            'mod' => 'integer|min:-20|max:20',
            'wild' => 'boolean',
            'wild_die' => 'integer|in:4,6,8,10,12',
            'target' => 'integer|min:1|max:40',
            'who' => 'nullable|string|max:120',
        ]);
        $r = $this->savage->trait($data['die'], $data['mod'] ?? 0, $data['wild'] ?? true, $data['wild_die'] ?? 6, $data['target'] ?? 4);

        $dice = 'd'.$r['die'].': '.implode('+', $r['trait']['rolls']);
        if ($r['wild']) {
            $dice .= ' · Selvagem d'.$r['wild']['sides'].': '.implode('+', $r['wild']['rolls']);
        }
        $mod = $r['modifier'] ? sprintf(' (%+d)', $r['modifier']) : '';
        $title = trim(($data['who'] ?? '').' · '.($data['label'] ?? 'Rolagem'), ' ·');
        $body = "{$dice}{$mod} → {$r['total']} contra {$r['target']} · {$r['outcome']}";

        return $this->reply([$this->record($campaign, 'roll', $title, $body, $r)], $campaign, $r);
    }

    public function damage(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'label' => 'nullable|string|max:120',
            'expr' => 'required|string|max:60',
            'strength' => 'nullable|string|max:12',
            'raise' => 'boolean',
            'toughness' => 'nullable|integer|min:0|max:60',
            'ap' => 'nullable|integer|min:0|max:60',
            'armor' => 'nullable|integer|min:0|max:60',
            'who' => 'nullable|string|max:120',
        ]);
        try {
            $r = $this->savage->damage($data['expr'], $data['strength'] ?? null, $data['raise'] ?? false, $data['toughness'] ?? null, $data['ap'] ?? 0, $data['armor'] ?? 0);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        $parts = collect($r['roll']['parts'])->map(fn ($p) => 'd'.$p['sides'].':'.implode('+', $p['rolls']))->implode(' ');
        if ($r['raiseBonus']) {
            $parts .= ' · ampliação d6:'.implode('+', $r['raiseBonus']['rolls']);
        }
        if ($r['roll']['modifier']) {
            $parts .= sprintf(' %+d', $r['roll']['modifier']);
        }
        $body = "{$data['expr']} → {$parts} = {$r['total']}";
        if ($r['effect']) {
            $body .= " contra Resistência {$r['effect']['toughness']} → {$r['effect']['text']}";
        }
        $title = trim(($data['who'] ?? '').' · '.($data['label'] ?? 'Dano'), ' ·');

        return $this->reply([$this->record($campaign, 'damage', $title, $body, $r)], $campaign, $r);
    }

    /** Qualquer expressão de dados (2d6, d100, 3d8+2...). Sem explosão, salvo pedido. */
    public function dice(Request $request, Campaign $campaign)
    {
        $data = $request->validate(['expr' => 'required|string|max:60', 'explode' => 'boolean', 'label' => 'nullable|string|max:120']);
        try {
            $r = $this->dice->expression($data['expr'], $data['explode'] ?? false);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }
        $parts = collect($r['parts'])->map(fn ($p) => implode('+', $p['rolls']))->implode(', ');
        $body = "{$data['expr']} → [{$parts}]".($r['modifier'] ? sprintf(' %+d', $r['modifier']) : '')." = {$r['total']}";

        return $this->reply([$this->record($campaign, 'roll', $data['label'] ?: 'Dados', $body, $r)], $campaign, $r);
    }

    public function table(Request $request, Campaign $campaign)
    {
        $data = $request->validate(['key' => 'required|string', 'mod' => 'integer|min:-20|max:20']);
        try {
            $r = $this->tables->roll($data['key'], $data['mod'] ?? 0);
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }
        $head = $r['card'] ? "Carta: {$r['card']}" : "Rolagem: {$r['roll']}";
        $body = "{$head} → {$r['text']}".($r['sub'] ? "\n({$r['sub']['roll']}) {$r['sub']['text']}" : '');

        return $this->reply([$this->record($campaign, 'table', $r['table'], $body, $r)], $campaign, $r);
    }

    /* ---------------- Combate (Baralho de Ação) ---------------- */

    public function deal(Request $request, Campaign $campaign)
    {
        $request->validate(['combatants' => 'present|array|max:60', 'combatants.*.name' => 'required|string|max:120']);
        // validate() devolve só os campos listados; aqui queremos a linha inteira (Aparar, Resistência, notas...).
        $combatants = array_values($request->input('combatants', []));
        $combat = $campaign->combat ?? [];
        $state = $combat['deck'] ?? $this->deck->newState();
        [$state, $order] = $this->deck->deal($state, $combatants);

        foreach ($order as &$c) {
            $c['cardLabel'] = ActionDeck::label($c['card']);
            $c['joker'] = ActionDeck::isJoker($c['card']);
        }
        unset($c);

        $combat['deck'] = $state;
        $combat['round'] = ($combat['round'] ?? 0) + 1;
        $combat['combatants'] = $order;
        $campaign->combat = $combat;
        $campaign->save();

        $body = collect($order)->map(fn ($c) => "{$c['cardLabel']} {$c['name']}")->implode(' · ');
        if (! empty($state['shuffleNext'])) {
            $body .= "\nCuringa na mesa: embaralhe no fim da rodada. Quem sacou o Curinga tem +2 nas rolagens e dano nesta rodada.";
        }
        $entry = $this->record($campaign, 'card', "Rodada {$combat['round']}", $body, ['order' => $order]);

        return $this->reply([$entry], $campaign, ['combat' => $combat]);
    }

    public function endCombat(Campaign $campaign)
    {
        $combat = $campaign->combat ?? [];
        $combat['round'] = 0;
        $combat['deck'] = $this->deck->newState();
        foreach ($combat['combatants'] ?? [] as $i => $c) {
            $combat['combatants'][$i]['card'] = null;
            $combat['combatants'][$i]['cardLabel'] = null;
        }
        $campaign->combat = $combat;
        $campaign->save();

        return $this->reply([$this->record($campaign, 'card', 'Fim do combate', 'Baralho embaralhado.')], $campaign, ['combat' => $combat]);
    }

    /* ---------------- Diário ---------------- */

    public function note(Request $request, Campaign $campaign)
    {
        $data = $request->validate(['body' => 'required|string|max:20000', 'title' => 'nullable|string|max:200']);

        return $this->reply([$this->record($campaign, 'note', $data['title'] ?? null, $data['body'])], $campaign);
    }

    public function updateEntry(Request $request, Campaign $campaign, JournalEntry $entry)
    {
        abort_unless($entry->campaign_id === $campaign->id, 404);
        $entry->update($request->validate(['body' => 'nullable|string|max:20000', 'title' => 'nullable|string|max:200']));

        return response()->json(['entry' => $entry]);
    }

    public function deleteEntry(Campaign $campaign, JournalEntry $entry)
    {
        abort_unless($entry->campaign_id === $campaign->id, 404);
        $entry->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Grava no diário. Sem campanha (ficha avulsa), devolve a entrada sem gravar.
     */
    private function record(Campaign $campaign, string $kind, ?string $title, ?string $body = null, ?array $data = null): JournalEntry
    {
        if ($campaign->exists) {
            return $campaign->log($kind, $title, $body, $data);
        }
        $e = new JournalEntry(['kind' => $kind, 'scene' => 0, 'title' => $title, 'body' => $body, 'data' => $data]);
        $e->created_at = now();

        return $e;
    }

    private function reply(array $entries, Campaign $campaign, array $result = [])
    {
        return response()->json([
            'entries' => $entries,
            'result' => $result,
            'campaign' => $campaign->only(['chaos_factor', 'scene', 'scene_title']),
        ]);
    }
}

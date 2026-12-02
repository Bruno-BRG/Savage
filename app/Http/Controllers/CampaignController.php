<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Character;
use App\Support\GameData;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'setting' => 'nullable|string|max:120',
            'character_id' => 'nullable|exists:characters,id',
        ]);

        $campaign = Campaign::create([
            'name' => $data['name'],
            'setting' => $data['setting'] ?? null,
            'threads' => [],
            'npcs' => [],
        ]);

        if (! empty($data['character_id'])) {
            Character::whereKey($data['character_id'])->update(['campaign_id' => $campaign->id]);
        }

        $campaign->log('scene', 'Cena 1', 'Início da aventura.');

        return redirect()->route('campaigns.show', $campaign);
    }

    /** Tela de jogo: aventura, heróis, combate e a gaveta com oráculo e dados. */
    public function show(Campaign $campaign, GameData $data)
    {
        $campaign->load('characters');

        return view('campaigns.show', [
            'campaign' => $campaign,
            'journal' => $campaign->journal()->latest('id')->limit(300)->get(),
            'freeCharacters' => Character::whereNull('campaign_id')->get(['id', 'name']),
            'game' => $data->forClient(),
        ]);
    }

    /** Salva o estado da aventura (a página envia JSON a cada mudança). */
    public function update(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:120',
            'setting' => 'sometimes|nullable|string|max:120',
            'chaos_factor' => 'sometimes|integer|min:1|max:9',
            'chaos_flavor' => 'sometimes|string|in:standard,mid,low,none',
            'scene' => 'sometimes|integer|min:1',
            'scene_title' => 'sometimes|nullable|string|max:2000',
            'threads' => 'sometimes|array',
            'npcs' => 'sometimes|array',
            'keyed_scenes' => 'sometimes|nullable|array',
            'combat' => 'sometimes|nullable|array',
            'notes' => 'sometimes|nullable|string|max:100000',
        ]);
        $campaign->update($data);

        return response()->json(['ok' => true, 'updated_at' => $campaign->updated_at]);
    }

    public function destroy(Campaign $campaign)
    {
        $campaign->delete();

        return redirect()->route('home')->with('status', 'Campanha apagada.');
    }

    /** Liga ou desliga um herói desta campanha. */
    public function attach(Request $request, Campaign $campaign)
    {
        $data = $request->validate(['character_id' => 'required|exists:characters,id', 'detach' => 'boolean']);
        Character::whereKey($data['character_id'])->update(['campaign_id' => ($data['detach'] ?? false) ? null : $campaign->id]);

        return back();
    }

    /** Baixa a campanha inteira (com heróis e diário) em JSON. */
    public function export(Campaign $campaign)
    {
        $payload = [
            'app' => 'savage-solo',
            'version' => 1,
            'campaign' => $campaign->only(['name', 'setting', 'chaos_factor', 'chaos_flavor', 'scene', 'scene_title', 'threads', 'npcs', 'keyed_scenes', 'combat', 'notes']),
            'characters' => $campaign->characters()->get(['name', 'data'])->toArray(),
            'journal' => $campaign->journal()->orderBy('id')->get(['kind', 'scene', 'title', 'body', 'data', 'created_at'])->toArray(),
        ];
        $file = str($campaign->name)->slug()->append('.json');

        return response()->streamDownload(fn () => print (json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), $file, ['Content-Type' => 'application/json']);
    }

    /** Exporta o diário como texto (Markdown). */
    public function exportJournal(Campaign $campaign)
    {
        $lines = ["# {$campaign->name}", ''];
        $scene = null;
        foreach ($campaign->journal()->orderBy('id')->get() as $e) {
            if ($e->scene !== $scene) {
                $scene = $e->scene;
                $lines[] = "\n## Cena {$scene}\n";
            }
            $lines[] = $e->kind === 'note'
                ? trim((string) $e->body)."\n"
                : '- **'.$e->title.'** '.str_replace("\n", ' — ', trim((string) $e->body));
        }
        $file = str($campaign->name)->slug()->append('-diario.md');

        return response()->streamDownload(fn () => print (implode("\n", $lines)), $file, ['Content-Type' => 'text/markdown']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|max:5120']);
        $json = json_decode(file_get_contents($request->file('file')->getRealPath()), true);
        if (! is_array($json) || ($json['app'] ?? null) !== 'savage-solo') {
            return back()->withErrors(['file' => 'Arquivo não reconhecido. Use um JSON exportado por este site.']);
        }

        $c = $json['campaign'] ?? [];
        $campaign = Campaign::create([
            'name' => ($c['name'] ?? 'Campanha').' (importada)',
            'setting' => $c['setting'] ?? null,
            'chaos_factor' => (int) ($c['chaos_factor'] ?? 5),
            'chaos_flavor' => $c['chaos_flavor'] ?? 'standard',
            'scene' => (int) ($c['scene'] ?? 1),
            'scene_title' => $c['scene_title'] ?? null,
            'threads' => $c['threads'] ?? [],
            'npcs' => $c['npcs'] ?? [],
            'keyed_scenes' => $c['keyed_scenes'] ?? [],
            'combat' => $c['combat'] ?? null,
            'notes' => $c['notes'] ?? null,
        ]);
        foreach ($json['characters'] ?? [] as $ch) {
            $campaign->characters()->create(['name' => $ch['name'] ?? 'Herói', 'data' => $ch['data'] ?? Character::blank()]);
        }
        foreach ($json['journal'] ?? [] as $e) {
            $campaign->journal()->create([
                'kind' => $e['kind'] ?? 'note', 'scene' => $e['scene'] ?? 1,
                'title' => $e['title'] ?? null, 'body' => $e['body'] ?? null, 'data' => $e['data'] ?? null,
            ]);
        }

        return redirect()->route('campaigns.show', $campaign);
    }
}

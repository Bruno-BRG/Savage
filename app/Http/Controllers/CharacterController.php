<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Support\GameData;
use Illuminate\Http\Request;

class CharacterController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:120',
            'campaign_id' => 'nullable|exists:campaigns,id',
        ]);
        $name = $data['name'] ?: 'Novo herói';
        $character = Character::create([
            'name' => $name,
            'campaign_id' => $data['campaign_id'] ?? null,
            'data' => Character::blank($name),
        ]);

        return $request->filled('campaign_id')
            ? redirect()->route('campaigns.show', [$data['campaign_id'], 'tab' => 'hero-'.$character->id])
            : redirect()->route('characters.show', $character);
    }

    public function show(Character $character, GameData $data)
    {
        return view('characters.show', ['character' => $character, 'game' => $data->forClient()]);
    }

    /** Recebe a ficha inteira em JSON. */
    public function update(Request $request, Character $character)
    {
        $data = $request->validate(['data' => 'required|array']);
        $sheet = array_replace(Character::blank(), $data['data']);
        $character->update([
            'name' => mb_substr(trim($sheet['name'] ?? '') ?: 'Sem nome', 0, 120),
            'data' => $sheet,
        ]);

        return response()->json(['ok' => true, 'updated_at' => $character->updated_at]);
    }

    public function duplicate(Character $character)
    {
        $copy = $character->replicate();
        $copy->name = $character->name.' (cópia)';
        $d = $copy->data;
        $d['name'] = $copy->name;
        $copy->data = $d;
        $copy->save();

        return redirect()->route('characters.show', $copy);
    }

    public function destroy(Character $character)
    {
        $character->delete();

        return redirect()->route('home')->with('status', 'Personagem apagado.');
    }

    public function export(Character $character)
    {
        $file = str($character->name)->slug()->append('.json');
        $payload = ['app' => 'savage-solo-character', 'version' => 1, 'name' => $character->name, 'data' => $character->data];

        return response()->streamDownload(fn () => print (json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), $file, ['Content-Type' => 'application/json']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|max:2048']);
        $json = json_decode(file_get_contents($request->file('file')->getRealPath()), true);
        if (! is_array($json) || ($json['app'] ?? null) !== 'savage-solo-character' || ! is_array($json['data'] ?? null)) {
            return back()->withErrors(['file' => 'Arquivo não reconhecido. Use uma ficha exportada por este site.']);
        }
        $c = Character::create([
            'name' => $json['name'] ?? 'Herói',
            'data' => array_replace(Character::blank(), $json['data']),
        ]);

        return redirect()->route('characters.show', $c);
    }
}

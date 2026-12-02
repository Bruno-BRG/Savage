<?php

use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PlayController;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/guia', [GuideController::class, 'index'])->name('guide');

// Campanhas
Route::post('/campanhas', [CampaignController::class, 'store'])->name('campaigns.store');
Route::post('/campanhas/importar', [CampaignController::class, 'import'])->name('campaigns.import');
Route::get('/campanhas/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
Route::put('/campanhas/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
Route::delete('/campanhas/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');
Route::post('/campanhas/{campaign}/herois', [CampaignController::class, 'attach'])->name('campaigns.attach');
Route::get('/campanhas/{campaign}/exportar', [CampaignController::class, 'export'])->name('campaigns.export');
Route::get('/campanhas/{campaign}/diario.md', [CampaignController::class, 'exportJournal'])->name('campaigns.journal');

// Mesa: oráculo, dados, tabelas, combate e diário (respostas em JSON)
Route::prefix('/campanhas/{campaign}/mesa')->name('play.')->controller(PlayController::class)->group(function () {
    Route::post('/destino', 'fate')->name('fate');
    Route::post('/evento', 'event')->name('event');
    Route::post('/sentido', 'meaning')->name('meaning');
    Route::post('/cena', 'scene')->name('scene');
    Route::post('/fim-de-cena', 'endScene')->name('endScene');
    Route::post('/descoberta', 'threadDiscovery')->name('discovery');
    Route::post('/caracteristica', 'trait')->name('trait');
    Route::post('/dano', 'damage')->name('damage');
    Route::post('/dados', 'dice')->name('dice');
    Route::post('/tabela', 'table')->name('table');
    Route::post('/cartas', 'deal')->name('deal');
    Route::post('/fim-de-combate', 'endCombat')->name('endCombat');
    Route::post('/nota', 'note')->name('note');
    Route::patch('/diario/{entry}', 'updateEntry')->name('entry.update');
    Route::delete('/diario/{entry}', 'deleteEntry')->name('entry.delete');
});

// Rolagens sem campanha (ficha avulsa): não gravam diário
Route::prefix('/rolar')->name('roll.')->group(function () {
    foreach (['caracteristica' => 'trait', 'dano' => 'damage', 'dados' => 'dice', 'tabela' => 'table'] as $path => $method) {
        Route::post("/{$path}", fn (Request $r) => app(PlayController::class)->{$method}($r, new Campaign))->name($method);
    }
});

// Personagens
Route::post('/personagens', [CharacterController::class, 'store'])->name('characters.store');
Route::post('/personagens/importar', [CharacterController::class, 'import'])->name('characters.import');
Route::get('/personagens/{character}', [CharacterController::class, 'show'])->name('characters.show');
Route::put('/personagens/{character}', [CharacterController::class, 'update'])->name('characters.update');
Route::delete('/personagens/{character}', [CharacterController::class, 'destroy'])->name('characters.destroy');
Route::post('/personagens/{character}/duplicar', [CharacterController::class, 'duplicate'])->name('characters.duplicate');
Route::get('/personagens/{character}/exportar', [CharacterController::class, 'export'])->name('characters.export');

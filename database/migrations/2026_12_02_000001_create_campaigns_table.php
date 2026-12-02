<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Uma campanha (aventura solo). Guarda o estado do Mythic:
 * fator de caos, cena atual, listas de enredos e de PNJs, e o combate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('setting')->nullable();          // cenário / gênero
            $table->unsignedTinyInteger('chaos_factor')->default(5);
            $table->unsignedInteger('scene')->default(1);
            $table->text('scene_title')->nullable();        // cena esperada atual
            $table->json('threads')->nullable();            // [{name, weight, progress, size, closed}]
            $table->json('npcs')->nullable();               // [{name, weight, notes}]
            $table->json('combat')->nullable();             // {round, combatants, deck}
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};

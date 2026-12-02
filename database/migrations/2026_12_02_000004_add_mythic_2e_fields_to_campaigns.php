<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('chaos_flavor', 20)->default('standard')->after('chaos_factor');
            $table->json('keyed_scenes')->nullable()->after('npcs');
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['chaos_flavor', 'keyed_scenes']);
        });
    }
};

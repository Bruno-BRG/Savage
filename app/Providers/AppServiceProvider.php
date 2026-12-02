<?php

namespace App\Providers;

use App\Game\Dice;
use App\Support\GameData;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(GameData::class, fn () => new GameData(resource_path('data')));
        // Dice sem gerador próprio usa random_int(). Nos testes, troque por um gerador fixo.
        $this->app->singleton(Dice::class, fn () => new Dice);
    }

    public function boot(): void {}
}

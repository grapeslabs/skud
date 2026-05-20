<?php

namespace GrapesLabs\PinvideoSkud;

use Illuminate\Support\ServiceProvider;

class PinvideoSkudServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Регистрация конфигурации
        $this->mergeConfigFrom(
            __DIR__.'/../config/pinvideo-skud.php', 'pinvideo-skud'
        );

        // Регистрация сервисов
        $this->app->singleton(Services\SkudService::class, function ($app) {
            return new Services\SkudService();
        });
    }

    public function boot()
    {
        // Публикация конфигурации
        $this->publishes([
            __DIR__.'/../config/pinvideo-skud.php' => config_path('pinvideo-skud.php'),
        ], 'pinvideo-skud-config');

        // Публикация миграций
        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'pinvideo-skud-migrations');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if (!$this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

    }
}
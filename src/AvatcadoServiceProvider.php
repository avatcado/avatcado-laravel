<?php

declare(strict_types=1);

namespace Avatcado\Laravel;

use Avatcado\Client;
use Avatcado\Http\Transport;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class AvatcadoServiceProvider extends ServiceProvider
{
    private const CONFIG = __DIR__ . '/../config/avatcado.php';

    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG, 'avatcado');
        if (!$this->app->bound(Client::class)) {
            $this->app->singleton(Client::class, static function (Application $app): Client {
                $settings = $app->make(Repository::class)->get('avatcado');
                $transport = $app->bound(Transport::class) ? $app->make(Transport::class) : null;
                if (!is_array($settings)) {
                    throw new \InvalidArgumentException('Check the Avatcado configuration.');
                }
                return ClientFactory::make($settings, $transport);
            });
        }
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'avatcado');
        if ($this->app->runningInConsole()) {
            $this->publishes([self::CONFIG => $this->app->configPath('avatcado.php')], 'avatcado-config');
        }
    }
}

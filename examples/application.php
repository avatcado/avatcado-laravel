<?php

declare(strict_types=1);

use Avatcado\Laravel\AvatcadoServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\TranslationServiceProvider;
use Illuminate\Validation\ValidationServiceProvider;

// A small standalone Laravel application. A full Laravel project discovers the provider automatically.
function exampleApplication(array $settings = [], ?Closure $customize = null): Application
{
    $app = new Application(__DIR__);
    $app->instance('config', new Repository([
        'app' => ['locale' => 'en', 'fallback_locale' => 'en'],
        'avatcado' => $settings,
    ]));
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication($app);
    $app->register(FilesystemServiceProvider::class);
    $app->register(TranslationServiceProvider::class);
    $app->register(ValidationServiceProvider::class);
    if ($customize !== null) {
        $customize($app);
    }
    $app->register(AvatcadoServiceProvider::class);
    $app->boot();
    return $app;
}

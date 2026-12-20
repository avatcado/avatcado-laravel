<?php

declare(strict_types=1);

namespace Avatcado\Laravel\Tests;

use Avatcado\Client;
use Avatcado\Http\Transport;
use Avatcado\Laravel\AvatcadoServiceProvider;
use Avatcado\Laravel\Facades\Avatcado;
use Avatcado\Testing\FakeTransport;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProviderTest extends TestCase
{
    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Application::setInstance(null);
    }

    public function testAutoDiscoveryAndPublishedConfig(): void
    {
        $manifest = json_decode(file_get_contents(dirname(__DIR__) . '/composer.json'), true);
        $laravel = $manifest['extra']['laravel'];
        self::assertSame([AvatcadoServiceProvider::class], $laravel['providers']);
        self::assertSame(Avatcado::class, $laravel['aliases']['Avatcado']);
        $app = exampleApplication(['timeout' => 3]);
        self::assertSame(3, $app['config']['avatcado.timeout']);
        self::assertSame(0, $app['config']['avatcado.max_retries']);
        $paths = ServiceProvider::pathsToPublish(AvatcadoServiceProvider::class, 'avatcado-config');
        self::assertContains($app->configPath('avatcado.php'), $paths);
        self::assertFileExists(array_key_first($paths));
    }

    public function testInjectedTransportAndConfiguration(): void
    {
        $http = (new FakeTransport())->vat('DE111111111');
        $app = exampleApplication([
            'api_key' => 'avat_test_local',
            'base_url' => 'https://proxy.example.test',
            'timeout' => '2.5',
            'total_timeout' => '4',
            'max_retries' => '1',
        ], static fn ($app) => $app->instance(Transport::class, $http));
        $client = $app->make(Client::class);
        self::assertSame($client, Avatcado::client());
        self::assertSame($client, $app->make(Client::class));
        self::assertTrue(Avatcado::vat()->validate('DE111111111')->data->valid);
        self::assertSame($client->webhooks, Avatcado::webhooks());
        self::assertSame($client->asyncVat, Avatcado::asyncVat());
        self::assertSame($client->rates, Avatcado::rates());
        self::assertSame($client->eori, Avatcado::eori());
        self::assertSame(2.5, $http->requests()[0]->timeout);
        self::assertSame('https://proxy.example.test/v1/validate?vat_number=DE111111111', $http->requests()[0]->url);
    }

    public function testExistingClientBindingWins(): void
    {
        $client = new Client('avat_test_local', new FakeTransport());
        $app = exampleApplication([], static fn ($app) => $app->instance(Client::class, $client));
        self::assertSame($client, $app->make(Client::class));
    }

    public function testFakeReplacesAnAlreadyResolvedClientWithoutReadingKeys(): void
    {
        $app = exampleApplication(['api_key' => 'avat_test_placeholder']);
        $original = $app->make(Client::class);
        $fake = Avatcado::fake()->vat('DE000000000', valid: false);
        self::assertNotSame($original, Avatcado::client());
        self::assertSame($app->make(Client::class), Avatcado::client());
        self::assertFalse($app->make(Client::class)->vat->validate('DE000000000')->data->valid);
        $fake->assertDone();
        $this->expectException(\LogicException::class);
        Avatcado::rates()->list();
    }

    public static function invalid(): iterable
    {
        yield [['api_key' => '']];
        yield [['api_key' => ['unexpected']]];
        yield [['timeout' => '1second']];
        yield [['total_timeout' => '-1']];
        yield [['max_retries' => '2.5']];
        yield [['max_retry_delay' => 'invalid']];
        yield [['base_url' => 'http://example.test']];
    }

    #[DataProvider('invalid')]
    public function testConfigurationProblemsAreLazyAndRedacted(array $values): void
    {
        $app = exampleApplication($values + ['api_key' => 'avat_test_do_not_log']);
        try {
            $app->make(Client::class);
            self::fail('Expected a configuration error.');
        } catch (\InvalidArgumentException $error) {
            self::assertStringNotContainsString('avat_test_do_not_log', (string) $error);
        }
    }
}

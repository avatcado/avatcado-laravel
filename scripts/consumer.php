<?php

declare(strict_types=1);

use Avatcado\Client;
use Avatcado\Http\Transport;
use Avatcado\Testing\FakeTransport;
use Avatcado\Laravel\AvatcadoServiceProvider;

require_once getcwd() . '/vendor/autoload.php';
require_once getcwd() . '/vendor/avatcado/laravel/examples/application.php';

$factory = static function (Transport $transport, string $origin): Client {
    if (
        !preg_match('~\Ahttp://127\.0\.0\.1:([1-9][0-9]{0,4})\z~', $origin, $parts)
        || (int) $parts[1] > 65535
    ) {
        throw new InvalidArgumentException('Use a numeric loopback URL and port for this consumer.');
    }
    $settings = [
        'api_key' => 'avat_test_sdk_fixture',
        'base_url' => $origin,
        'timeout' => 300,
        'max_retries' => 0,
    ];
    $app = exampleApplication($settings, static fn ($app) => $app->instance(Transport::class, $transport));
    return $app->make(Client::class);
};

if (realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) {
    return $factory;
}

foreach (['', 'https://api.avatcado.com', 'http://127.0.0.1:8800@host.invalid', 'http://127.0.0.1:65536'] as $bad) {
    try {
        $factory(new FakeTransport(), $bad);
        throw new RuntimeException('The consumer accepted an unsafe address.');
    } catch (InvalidArgumentException) {
        continue;
    }
}

$http = (new FakeTransport())->vat('DE000000000', valid: false);
$client = $factory($http, 'http://127.0.0.1:8800');
$answer = $client->vat->validate('DE000000000', requestId: 'offline');
$http->assertDone();
$request = $http->requests()[0];
$provider = (new ReflectionClass(AvatcadoServiceProvider::class))->getFileName();
if (
    $provider !== realpath('vendor/avatcado/laravel/src/AvatcadoServiceProvider.php') || $answer->data->valid
    || $request->headers['Authorization'] !== 'Bearer avat_test_sdk_fixture'
    || $request->headers['X-Request-Id'] !== 'offline' || $request->timeout !== 300.0
    || $request->url !== 'http://127.0.0.1:8800/v1/validate?vat_number=DE000000000'
) {
    throw new RuntimeException('Unexpected installed integration behavior.');
}
echo "Verified the installed integration and transport override.\n";

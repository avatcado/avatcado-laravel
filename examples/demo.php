<?php

declare(strict_types=1);

use Avatcado\Example\CheckoutController;
use Avatcado\Client;
use Avatcado\Testing\FakeTransport;
use Illuminate\Http\Request;

require_once getcwd() . '/vendor/autoload.php';
require_once __DIR__ . '/application.php';
require_once __DIR__ . '/CheckoutController.php';

$app = exampleApplication();
// Synthetic primary-source replies exercise both decisions without any registry call.
$answer = static fn (string $number, bool $valid): array => [
    'data' => [
        'vat_number' => $number, 'country_code' => 'DE', 'requested_at' => '2026-01-15T12:00:00Z', 'valid' => $valid,
    ],
    'meta' => [
        'request_id' => 'offline', 'source' => 'vies', 'source_status' => 'live', 'cached' => false, 'stale' => false,
    ],
];
$http = (new FakeTransport())
    ->respond(200, $answer('DE111111111', true))
    ->respond(200, $answer('DE000000000', false))
    ->error(503, 'upstream_unavailable')
    ->respond(200, [
        'data' => [
            'vat_number' => 'DE555555555',
            'valid' => false,
            'country_code' => 'DE',
            'requested_at' => '2026-01-15T12:00:00Z',
        ],
        'meta' => [
            'request_id' => 'offline-stale',
            'source_status' => 'unavailable',
            'cached' => true,
            'stale' => true,
        ],
    ])
    ->vat('DE111111111');
$app->instance(Client::class, new Client('avat_live_fixture', $http));

$controller = $app->make(CheckoutController::class);
foreach (['DE111111111', 'DE000000000', 'DE123', 'DE999999999', 'DE555555555', 'DE111111111'] as $value) {
    $request = Request::create('/checkout', 'POST', ['vat' => $value]);
    $response = $controller($request);
    $data = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    echo $response->getStatusCode() . ' ' . $data['status'] . PHP_EOL;
}
$http->assertDone();

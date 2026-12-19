# Avatcado for Laravel

<img src="https://www.avatcado.com/logo-512.png" width="64" height="64" alt="" />

[![CI](https://github.com/avatcado/avatcado-laravel/actions/workflows/ci.yml/badge.svg)](https://github.com/avatcado/avatcado-laravel/actions/workflows/ci.yml)
![Laravel](https://img.shields.io/badge/Laravel-12%20%7C%2013-FF2D20)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

Check VAT, GST and EORI formats inside a Laravel form without credentials. Opt into registration checks when a workflow needs them. Use the same [PHP SDK](https://github.com/avatcado/avatcado-php) client for batch validation, rates, asynchronous jobs and signed callbacks.

**Release status** · The first Packagist release is in preparation. To try the checkout with a verified PHP SDK archive, follow [the development instructions](CONTRIBUTING.md). Once the packages are available, install with `composer require avatcado/laravel:^0.1`.

| Laravel | Tested PHP versions | PHP SDK |
| --- | --- | --- |
| 12 | 8.3, 8.4, 8.5 | ^0.1.0 |
| 13 | 8.3, 8.4, 8.5, 8.6 | ^0.1.0 |

Use Composer 2 with cURL, JSON and hash. Laravel discovers `Avatcado\Laravel\AvatcadoServiceProvider` and the `Avatcado` facade through package metadata. Applications that disable discovery can add the provider to `bootstrap/providers.php`.

## Start with a local rule

```php
use Avatcado\Laravel\Rules\EoriFormat;
use Avatcado\Laravel\Rules\VatFormat;

$request->validate([
    'vat' => ['bail', 'required', 'string', new VatFormat()],
    'eori' => ['nullable', 'string', new EoriFormat()],
]);
```

`VatFormat` covers VAT and Australian GST, including supported checksums and common separators. `EoriFormat` uses separate customs rules. Both distinguish an unsupported prefix from malformed input. A recognized format alone says nothing about registration. Use `required` or `nullable` to express whether your form needs a number.

## Configure the client

Set `AVATCADO_API_KEY` in the server environment. A test key can simulate individual validations. To customize the defaults, publish the configuration.

```sh
php artisan vendor:publish --tag=avatcado-config
```

| Setting | Environment variable | Default |
| --- | --- | --- |
| `api_key` | `AVATCADO_API_KEY` | Required for API operations |
| `base_url` | `AVATCADO_BASE_URL` | `https://api.avatcado.com` |
| `timeout` | `AVATCADO_TIMEOUT` | 30 seconds per attempt |
| `total_timeout` | `AVATCADO_TOTAL_TIMEOUT` | No additional call budget |
| `max_retries` | `AVATCADO_MAX_RETRIES` | 0 |
| `max_retry_delay` | `AVATCADO_MAX_RETRY_DELAY` | 60 seconds |

The client is a lazy singleton. A missing key leaves local rules usable and prevents remote work. Keep Laravel's configuration cache private and rebuild it through your normal deployment process when values change. Use a trusted endpoint. Do not copy secrets into source files, screenshots or request logs.

## Require a registered number explicitly

```php
use Avatcado\Client;
use Avatcado\Laravel\Rules\RegisteredEori;
use Avatcado\Laravel\Rules\RegisteredVat;

$client = app(Client::class);
$request->validate([
    'vat' => ['bail', 'required', new RegisteredVat($client, cache: false, fallback: false)],
    'eori' => ['nullable', new RegisteredEori($client)],
]);
```

For default options, use `app(RegisteredVat::class)` or `app(RegisteredEori::class)`. Both run the local check before making an API request. Each well-formed value can consume a request. Run remote checks on intentional submissions and rate-limit the route.

`RegisteredVat` accepts `requesterVatNumber`, `cache` and `fallback`. A requester normally disables both cache and fallback. Omitting a flag delegates to the API. Explicit `false` is preserved. No consultation reference is invented.

A completed negative result from the expected primary source adds a registration error. Format errors have their own message. When you supply a requester VAT number, an API format error may also refer to the requester. The rule propagates that exception for investigation. Outages and configuration problems also propagate as typed exceptions.

`Avatcado\Laravel\UnconfirmedRegistration` signals that no registration decision was made. Its `status` is `Avatcado\RegistrationStatus::Simulated` for test keys and simulated responses, or `Review` for missing or inconsistent evidence, mismatched numbers, stale answers, national fallback and disallowed cache hits. Keep both out of the approval path. The example below groups them for review.

```php
use Avatcado\Exception\NetworkException;
use Avatcado\Exception\RateLimitException;
use Avatcado\Exception\UpstreamException;
use Avatcado\Laravel\Rules\RegisteredVat;
use Avatcado\Laravel\UnconfirmedRegistration;

try {
    $request->validate(['vat' => ['required', app(RegisteredVat::class)]]);
} catch (UnconfirmedRegistration) {
    return response()->json(['status' => 'review'], 409);
} catch (NetworkException | RateLimitException | UpstreamException) {
    return response()->json(['status' => 'pending'], 503);
}
```

Handle credential and authorization errors through your operational reporting. Keep raw arguments and request bodies out of traces. To customize messages, override `lang/vendor/avatcado/en/validation.php` with translations for `format`, `unsupported` and `unregistered`.

## Use the SDK directly

Type-hint `Avatcado\Client` in a controller or queued job. The facade resolves the same instance.

```php
use Avatcado\Laravel\Facades\Avatcado;

$result = Avatcado::vat()->validate('DE111111111', requestId: 'checkout-example');
$rate = Avatcado::rates()->get('NL');
```

The facade also exposes `eori()`, `asyncVat()`, `webhooks()` and `client()`. Inspect `$result->data->valid`, `$result->meta->sourceStatus` and `$result->meta->requestId`. A valid registration can lack public company details. Use `Avatcado\Webhook\Verifier::verify($request->getContent(), $request->headers->all(), $secret)` before decoding any callback. Deduplicate using signed job or batch IDs. Test keys cannot queue asynchronous validations. Webhook administration can still trigger real deliveries.

## Test without HTTP

```php
use Avatcado\Laravel\Facades\Avatcado;

$fake = Avatcado::fake()
    ->vat('DE000000000', valid: false)
    ->error(503, 'upstream_unavailable');

$negative = Avatcado::vat()->validate('DE000000000');
try {
    Avatcado::vat()->validate('DE999999999');
} catch (\Avatcado\Exception\UpstreamException) {
    // Exercise the pending state.
}
$fake->assertDone();
```

Install the fake before resolving controllers and rules. It swaps the facade and container binding in the current application. Previously injected references still point to their original client. Unexpected calls fail locally. Use a fresh application for each test. The facade fake uses test mode. To exercise a positive or negative registration decision offline, inject a fake transport with an explicit primary-source fixture as in [the demo](examples/demo.php).

For custom HTTP behavior bind `Avatcado\Http\Transport` in a service provider before the client is resolved. An existing `Avatcado\Client` binding takes precedence. For multiple accounts, bind an explicit scoped client per tenant and inject it directly. Avoid changing a process-wide singleton between requests.

## Run the reference checkout

After installing development dependencies, run `php examples/demo.php`. It boots a real Laravel application with an injected controller and a fake transport. It prints registered, unregistered, format, pending, review and simulated responses without making HTTP calls. See the [application](examples/application.php), [controller](examples/CheckoutController.php), [tests](tests), [contribution and compatibility policy](CONTRIBUTING.md) and [security policy](SECURITY.md).

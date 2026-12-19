<?php

declare(strict_types=1);

namespace Avatcado\Laravel\Facades;

use Avatcado\Client;
use Avatcado\Resource\AsyncVat;
use Avatcado\Resource\Eori;
use Avatcado\Resource\Rates;
use Avatcado\Resource\Vat;
use Avatcado\Resource\Webhooks;
use Avatcado\Testing\FakeTransport;
use Illuminate\Support\Facades\Facade;

final class Avatcado extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Client::class;
    }

    public static function client(): Client
    {
        $client = static::getFacadeRoot();
        if (!$client instanceof Client) {
            throw new \LogicException('The Avatcado provider has not been registered.');
        }
        return $client;
    }

    /** Replace the container singleton and facade in this application with an empty offline queue. */
    public static function fake(): FakeTransport
    {
        $transport = new FakeTransport();
        static::swap(new Client('avat_test_local', $transport));
        return $transport;
    }

    public static function vat(): Vat
    {
        return self::client()->vat;
    }

    public static function eori(): Eori
    {
        return self::client()->eori;
    }

    public static function rates(): Rates
    {
        return self::client()->rates;
    }

    public static function asyncVat(): AsyncVat
    {
        return self::client()->asyncVat;
    }

    public static function webhooks(): Webhooks
    {
        return self::client()->webhooks;
    }
}

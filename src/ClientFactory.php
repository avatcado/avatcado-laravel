<?php

declare(strict_types=1);

namespace Avatcado\Laravel;

use Avatcado\Client;
use Avatcado\Http\Transport;

/** @internal */
final class ClientFactory
{
    /** @param array<array-key, mixed> $settings */
    public static function make(#[\SensitiveParameter] array $settings, ?Transport $transport): Client
    {
        $apiKey = $settings['api_key'] ?? null;
        $url = $settings['base_url'] ?? null;
        $retries = $settings['max_retries'] ?? null;
        $budget = $settings['total_timeout'] ?? null;
        if (
            !is_string($apiKey) || !is_string($url)
            || !(is_int($retries) || (is_string($retries) && preg_match('/\A[0-9]+\z/', $retries)))
        ) {
            throw new \InvalidArgumentException('Check the Avatcado API key, base URL and retry count.');
        }

        return new Client(
            $apiKey,
            $transport,
            $url,
            timeout: self::seconds($settings['timeout'] ?? null),
            totalTimeout: $budget === null ? null : self::seconds($budget),
            maxRetries: (int) $retries,
            maxRetryDelay: self::seconds($settings['max_retry_delay'] ?? null),
        );
    }

    private static function seconds(#[\SensitiveParameter] mixed $value): float
    {
        if (!is_numeric($value)) {
            throw new \InvalidArgumentException('Use numbers of seconds for Avatcado timeouts and retry delays.');
        }
        return (float) $value;
    }
}

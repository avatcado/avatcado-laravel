<?php

declare(strict_types=1);

namespace Avatcado\Laravel\Rules;

use Avatcado\Client;
use Avatcado\RegistrationStatus;

final readonly class RegisteredEori extends EoriFormat
{
    public function __construct(private Client $client, private ?bool $cache = null)
    {
    }

    protected function registration(#[\SensitiveParameter] string $value): RegistrationStatus
    {
        $answer = $this->client->eori->validate($value, $this->cache);
        return $this->client->registrationStatus($value, $answer, $this->cache ?? true);
    }

    protected function customerFormatCode(): string
    {
        return 'invalid_eori_format';
    }
}

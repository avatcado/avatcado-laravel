<?php

declare(strict_types=1);

namespace Avatcado\Laravel\Rules;

use Avatcado\Client;
use Avatcado\RegistrationStatus;

final readonly class RegisteredVat extends VatFormat
{
    public function __construct(
        private Client $client,
        #[\SensitiveParameter] private ?string $requesterVatNumber = null,
        private ?bool $cache = null,
        private ?bool $fallback = null,
    ) {
    }

    protected function registration(#[\SensitiveParameter] string $value): RegistrationStatus
    {
        $answer = $this->client->vat->validate($value, $this->requesterVatNumber, $this->cache, $this->fallback);
        return $this->client->registrationStatus($value, $answer, $this->cache ?? $this->requesterVatNumber === null);
    }

    protected function customerFormatCode(): ?string
    {
        // The API can use the same format error for the merchant's requester number.
        return $this->requesterVatNumber === null ? 'invalid_vat_format' : null;
    }

    /** @return array{redacted: true} */
    public function __debugInfo(): array
    {
        return ['redacted' => true];
    }
}

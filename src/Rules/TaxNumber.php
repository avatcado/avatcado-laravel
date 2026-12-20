<?php

declare(strict_types=1);

namespace Avatcado\Laravel\Rules;

use Avatcado\Exception\ValidationException;
use Avatcado\FormatStatus;
use Avatcado\Laravel\UnconfirmedRegistration;
use Avatcado\RegistrationStatus;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** @internal */
abstract readonly class TaxNumber implements ValidationRule
{
    abstract protected function format(#[\SensitiveParameter] string $value): FormatStatus;

    /** Local checks leave registration unknown. */
    protected function registration(#[\SensitiveParameter] string $value): ?RegistrationStatus
    {
        return null;
    }

    protected function customerFormatCode(): ?string
    {
        return null;
    }

    final public function validate(string $attribute, #[\SensitiveParameter] mixed $value, Closure $fail): void
    {
        $format = is_string($value) ? $this->format($value) : FormatStatus::Malformed;
        if ($format === FormatStatus::Unsupported) {
            $fail('avatcado::validation.unsupported')->translate();
            return;
        }
        if (!is_string($value) || $format === FormatStatus::Malformed) {
            $fail('avatcado::validation.format')->translate();
            return;
        }

        try {
            $result = $this->registration($value);
        } catch (ValidationException $error) {
            if ($error->statusCode !== 422 || $error->errorCode !== $this->customerFormatCode()) {
                throw $error;
            }
            $fail('avatcado::validation.format')->translate();
            return;
        }
        if ($result === null || $result === RegistrationStatus::Registered) {
            return;
        }
        if ($result !== RegistrationStatus::Unregistered) {
            throw new UnconfirmedRegistration($result);
        }
        $fail('avatcado::validation.unregistered')->translate();
    }
}

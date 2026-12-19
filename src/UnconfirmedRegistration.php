<?php

declare(strict_types=1);

namespace Avatcado\Laravel;

use Avatcado\RegistrationStatus;

/** The API returned an answer whose source or freshness needs a business decision. */
final class UnconfirmedRegistration extends \RuntimeException
{
    public function __construct(public readonly RegistrationStatus $status = RegistrationStatus::Review)
    {
        parent::__construct($status === RegistrationStatus::Simulated
            ? 'A simulated check cannot establish registration.'
            : 'The registration requires review. Check the number, source and freshness.');
    }

    public function __toString(): string
    {
        return $this->getMessage();
    }
}

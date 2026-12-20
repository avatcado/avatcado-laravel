<?php

declare(strict_types=1);

namespace Avatcado\Laravel\Rules;

use Avatcado\FormatStatus;
use Avatcado\VatFormat as Syntax;

readonly class VatFormat extends TaxNumber
{
    protected function format(#[\SensitiveParameter] string $value): FormatStatus
    {
        return Syntax::check($value);
    }
}

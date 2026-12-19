<?php

declare(strict_types=1);

namespace Avatcado\Laravel\Rules;

use Avatcado\EoriFormat as Syntax;
use Avatcado\FormatStatus;

readonly class EoriFormat extends TaxNumber
{
    protected function format(#[\SensitiveParameter] string $value): FormatStatus
    {
        return Syntax::check($value);
    }
}

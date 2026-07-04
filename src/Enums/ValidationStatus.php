<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Enums;

enum ValidationStatus: string
{
    case Valid = 'valid';
    case Invalid = 'invalid';
    case Inconclusive = 'inconclusive';
}

<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Enums;

enum Placement: string
{
    case Prepend = 'prepend';
    case Append = 'append';
}

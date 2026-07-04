<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Enums;

enum StepName: string
{
    case Syntax = 'syntax';
    case Dns = 'dns';
    case Mx = 'mx';
    case Smtp = 'smtp';
}

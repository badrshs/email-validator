<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Badrshs\EmailValidator\DTO\ValidationResult validate(string $email)
 * @method static \Badrshs\EmailValidator\DTO\BulkResult validateMany(array $emails)
 * @method static \Badrshs\EmailValidator\DTO\BulkResult validateRange(string $baseEmail, int $start, int $end, string|\Badrshs\EmailValidator\Enums\Placement $placement = \Badrshs\EmailValidator\Enums\Placement::Append)
 *
 * @see \Badrshs\EmailValidator\EmailValidator
 */
final class EmailValidator extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Badrshs\EmailValidator\EmailValidator::class;
    }
}

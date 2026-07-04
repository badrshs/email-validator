<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Support;

trait SuppressesDnsWarnings
{
    /**
     * PHP's DNS functions emit warnings on lookup failure. The `@` operator alone
     * isn't reliable under PHPUnit's error handler, so swap in a no-op handler.
     */
    private function withoutDnsWarnings(callable $callback): mixed
    {
        set_error_handler(static fn (): bool => true);

        try {
            return $callback();
        } finally {
            restore_error_handler();
        }
    }
}

<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Support;

use Badrshs\EmailValidator\Enums\Placement;

final class EmailRangeGenerator
{
    /** @return list<string> */
    public static function generate(
        string $baseEmail,
        int $start,
        int $end,
        Placement $placement = Placement::Append,
    ): array {
        $atPos = strrpos($baseEmail, '@');

        if ($atPos === false) {
            throw new \InvalidArgumentException('Invalid base email — missing @');
        }

        $prefix = substr($baseEmail, 0, $atPos);
        $domain = substr($baseEmail, $atPos + 1);

        $lo = min($start, $end);
        $hi = max($start, $end);

        $emails = [];
        for ($i = $lo; $i <= $hi; $i++) {
            $emails[] = $placement === Placement::Prepend
                ? "{$i}{$prefix}@{$domain}"
                : "{$prefix}{$i}@{$domain}";
        }

        return $emails;
    }
}

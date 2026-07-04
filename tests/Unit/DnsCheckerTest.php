<?php

declare(strict_types=1);

use Badrshs\EmailValidator\Steps\DnsChecker;

it('resolves a known good domain', function () {
    $result = (new DnsChecker())->check('gmail.com');

    expect($result->passed)->toBeTrue()
        ->and($result->step->value)->toBe('dns')
        ->and($result->details)->not->toBeNull();
});

it('fails for a nonexistent domain', function () {
    $result = (new DnsChecker())->check('thisdoesnotexist12345.com');

    expect($result->passed)->toBeFalse()
        ->and($result->step->value)->toBe('dns');
});

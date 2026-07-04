<?php

declare(strict_types=1);

use Badrshs\EmailValidator\Steps\MxChecker;

it('finds mx records for gmail.com sorted by priority', function () {
    $result = (new MxChecker())->check('gmail.com');

    expect($result->passed)->toBeTrue()
        ->and($result->step->value)->toBe('mx')
        ->and($result->details['mx_records'])->not->toBeEmpty();

    $priorities = array_column($result->details['mx_records'], 'priority');
    $sorted = $priorities;
    sort($sorted);
    expect($priorities)->toBe($sorted);
});

it('fails for a nonexistent domain', function () {
    $result = (new MxChecker())->check('thisdoesnotexist12345.com');

    expect($result->passed)->toBeFalse()
        ->and($result->step->value)->toBe('mx');
});

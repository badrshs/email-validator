<?php

declare(strict_types=1);

use Badrshs\EmailValidator\Enums\Placement;
use Badrshs\EmailValidator\Support\EmailRangeGenerator;

it('appends the number after the local part by default', function () {
    $emails = EmailRangeGenerator::generate('user@example.com', 1, 3);

    expect($emails)->toBe([
        'user1@example.com',
        'user2@example.com',
        'user3@example.com',
    ]);
});

it('prepends the number before the local part', function () {
    $emails = EmailRangeGenerator::generate('user@example.com', 1, 3, Placement::Prepend);

    expect($emails)->toBe([
        '1user@example.com',
        '2user@example.com',
        '3user@example.com',
    ]);
});

it('normalizes a reversed start/end range', function () {
    $emails = EmailRangeGenerator::generate('user@example.com', 5, 3);

    expect($emails)->toBe([
        'user3@example.com',
        'user4@example.com',
        'user5@example.com',
    ]);
});

it('produces a single email for an equal start and end', function () {
    $emails = EmailRangeGenerator::generate('user@example.com', 2, 2);

    expect($emails)->toBe(['user2@example.com']);
});

it('throws when the base email has no @', function () {
    EmailRangeGenerator::generate('not-an-email', 1, 2);
})->throws(InvalidArgumentException::class, 'Invalid base email — missing @');

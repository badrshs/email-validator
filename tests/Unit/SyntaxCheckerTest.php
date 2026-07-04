<?php

declare(strict_types=1);

use Badrshs\EmailValidator\Steps\SyntaxChecker;

it('accepts valid email formats', function (string $email) {
    $result = (new SyntaxChecker())->check($email);

    expect($result->passed)->toBeTrue()
        ->and($result->step->value)->toBe('syntax');
})->with([
    'simple' => 'user@example.com',
    'plus tag' => 'user+tag@example.com',
    'dotted local part' => 'first.last@example.com',
    'subdomain' => 'user@mail.example.com',
    'digits in local part' => 'user123@example.com',
    'hyphenated domain' => 'user@my-domain.com',
]);

it('rejects invalid email formats', function (string $email) {
    $result = (new SyntaxChecker())->check($email);

    expect($result->passed)->toBeFalse()
        ->and($result->step->value)->toBe('syntax');
})->with([
    'no @' => 'userexample.com',
    'empty string' => '',
    'double @' => 'user@@example.com',
    'no domain' => 'user@',
    'no local part' => '@example.com',
    'embedded space' => 'user name@example.com',
    'whitespace only' => '   ',
]);

<?php

declare(strict_types=1);

use Badrshs\EmailValidator\DTO\BulkResult;
use Badrshs\EmailValidator\DTO\StepResult;
use Badrshs\EmailValidator\DTO\ValidationResult;
use Badrshs\EmailValidator\Enums\StepName;
use Badrshs\EmailValidator\Enums\ValidationStatus;

it('serializes a StepResult to array and json with expected keys', function () {
    $step = new StepResult(StepName::Syntax, true, 'ok', ['normalized' => 'user@example.com']);

    expect($step->toArray())->toBe([
        'step' => 'syntax',
        'passed' => true,
        'message' => 'ok',
        'details' => ['normalized' => 'user@example.com'],
    ]);

    expect(json_decode(json_encode($step), true))->toBe($step->toArray());
});

it('serializes a ValidationResult to array with expected keys', function () {
    $step = new StepResult(StepName::Syntax, true, 'ok');
    $result = new ValidationResult('user@example.com', true, ValidationStatus::Valid, [$step]);

    expect($result->toArray())->toBe([
        'email' => 'user@example.com',
        'isValid' => true,
        'status' => 'valid',
        'steps' => [$step->toArray()],
        'error' => null,
    ]);
});

it('serializes a BulkResult to array with expected keys', function () {
    $step = new StepResult(StepName::Syntax, true, 'ok');
    $result = new ValidationResult('user@example.com', true, ValidationStatus::Valid, [$step]);
    $bulk = new BulkResult([$result], 1, 1, 0, 0);

    expect($bulk->toArray())->toBe([
        'results' => [$result->toArray()],
        'total' => 1,
        'valid' => 1,
        'invalid' => 0,
        'inconclusive' => 0,
    ]);
});

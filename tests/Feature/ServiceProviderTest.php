<?php

declare(strict_types=1);

use Badrshs\EmailValidator\EmailValidator;
use Badrshs\EmailValidator\Facades\EmailValidator as EmailValidatorFacade;

it('resolves the validator as a singleton from the container', function () {
    $first = $this->app->make(EmailValidator::class);
    $second = $this->app->make(EmailValidator::class);

    expect($first)->toBe($second);
});

it('merges the default config', function () {
    expect(config('email-validator.smtp_timeout'))->toBe(10);
});

it('resolves validation through the facade', function () {
    $result = EmailValidatorFacade::validate('not-an-email');

    expect($result->status->value)->toBe('invalid');
});

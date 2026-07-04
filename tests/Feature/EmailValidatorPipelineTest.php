<?php

declare(strict_types=1);

use Badrshs\EmailValidator\Config\ValidatorConfig;
use Badrshs\EmailValidator\EmailValidator;
use Badrshs\EmailValidator\Smtp\SmtpResponse;
use Badrshs\EmailValidator\Steps\SmtpChecker;
use Badrshs\EmailValidator\Tests\Fakes\FakeSmtpConnector;

/** @return list<SmtpResponse> */
function pipelineFakeSmtpQueue(int $realRcptCode, int $catchAllProbeCode = 550): array
{
    return [
        new SmtpResponse(220, 'mail ESMTP'),
        new SmtpResponse(250, 'Hello'),
        new SmtpResponse(250, 'OK'),
        new SmtpResponse($catchAllProbeCode, 'response'),
        new SmtpResponse(250, 'OK'),
        new SmtpResponse(250, 'OK'),
        new SmtpResponse($realRcptCode, 'response'),
        new SmtpResponse(221, 'Bye'),
    ];
}

/** @param list<SmtpResponse> $responseQueue */
function validatorWithFakeSmtp(array $responseQueue): EmailValidator
{
    $config = new ValidatorConfig();

    return new EmailValidator(
        config: $config,
        smtpChecker: new SmtpChecker($config, new FakeSmtpConnector($responseQueue)),
    );
}

it('short-circuits after invalid syntax', function () {
    $result = (new EmailValidator())->validate('not-an-email');

    expect($result->status->value)->toBe('invalid')
        ->and($result->isValid)->toBeFalse()
        ->and($result->steps)->toHaveCount(1)
        ->and($result->steps[0]->step->value)->toBe('syntax');
});

it('short-circuits after a nonexistent domain', function () {
    $result = (new EmailValidator())->validate('user@thisdoesnotexist12345.com');

    expect($result->status->value)->toBe('invalid')
        ->and($result->steps)->toHaveCount(2)
        ->and($result->steps[1]->step->value)->toBe('dns');
});

it('runs the full pipeline and reports valid on a verified mailbox', function () {
    $validator = validatorWithFakeSmtp(pipelineFakeSmtpQueue(250));

    $result = $validator->validate('test@gmail.com');

    expect($result->steps)->toHaveCount(4)
        ->and(array_map(fn ($step) => $step->step->value, $result->steps))->toBe(['syntax', 'dns', 'mx', 'smtp'])
        ->and($result->status->value)->toBe('valid')
        ->and($result->isValid)->toBeTrue();
});

it('reports invalid when smtp rejects the mailbox', function () {
    $validator = validatorWithFakeSmtp(pipelineFakeSmtpQueue(550));

    $result = $validator->validate('test@gmail.com');

    expect($result->status->value)->toBe('invalid')
        ->and($result->isValid)->toBeFalse();
});

it('reports inconclusive on a catch-all domain', function () {
    $validator = validatorWithFakeSmtp(pipelineFakeSmtpQueue(250, catchAllProbeCode: 250));

    $result = $validator->validate('test@gmail.com');

    expect($result->status->value)->toBe('inconclusive')
        ->and($result->isValid)->toBeTrue();
});

it('reports inconclusive on greylisting', function () {
    $validator = validatorWithFakeSmtp(pipelineFakeSmtpQueue(451));

    $result = $validator->validate('test@gmail.com');

    expect($result->status->value)->toBe('inconclusive')
        ->and($result->isValid)->toBeTrue();
});

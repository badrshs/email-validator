<?php

declare(strict_types=1);

use Badrshs\EmailValidator\Config\ValidatorConfig;
use Badrshs\EmailValidator\Smtp\SmtpResponse;
use Badrshs\EmailValidator\Steps\SmtpChecker;
use Badrshs\EmailValidator\Tests\Fakes\FakeSmtpConnector;

/** @return list<SmtpResponse> */
function smtpHappyPathQueue(int $realRcptCode, int $catchAllProbeCode = 550): array
{
    return [
        new SmtpResponse(220, 'mail.example.com ESMTP'),
        new SmtpResponse(250, 'Hello'),
        new SmtpResponse(250, 'OK'),
        new SmtpResponse($catchAllProbeCode, 'response'),
        new SmtpResponse(250, 'OK'),
        new SmtpResponse(250, 'OK'),
        new SmtpResponse($realRcptCode, 'response'),
        new SmtpResponse(221, 'Bye'),
    ];
}

it('reports no mx hosts when the list is empty', function () {
    $checker = new SmtpChecker(new ValidatorConfig(), new FakeSmtpConnector([]));

    $result = $checker->check('user@example.com', []);

    expect($result->passed)->toBeFalse()
        ->and($result->message)->toBe('No MX hosts to check');
});

it('verifies a mailbox on 250/251', function (int $code) {
    $connector = new FakeSmtpConnector(smtpHappyPathQueue($code));
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx.example.com']);

    expect($result->passed)->toBeTrue()
        ->and($result->details['code'])->toBe($code)
        ->and($result->details['catch_all'] ?? null)->toBeNull();
})->with([250, 251]);

it('marks a mailbox not found on 550/553', function (int $code) {
    $connector = new FakeSmtpConnector(smtpHappyPathQueue($code));
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx.example.com']);

    expect($result->passed)->toBeFalse()
        ->and($result->details['code'])->toBe($code);
})->with([550, 553]);

it('detects a catch-all domain', function () {
    $connector = new FakeSmtpConnector(smtpHappyPathQueue(250, catchAllProbeCode: 250));
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx.example.com']);

    expect($result->passed)->toBeTrue()
        ->and($result->details['catch_all'])->toBeTrue();
});

it('treats greylisting and unverifiable codes as inconclusive-eligible passes', function (int $code) {
    $connector = new FakeSmtpConnector(smtpHappyPathQueue($code));
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx.example.com']);

    expect($result->passed)->toBeTrue()
        ->and($result->details['code'])->toBe($code);
})->with([252, 450, 451]);

it('treats a full mailbox (552) as existing', function () {
    $connector = new FakeSmtpConnector(smtpHappyPathQueue(552));
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx.example.com']);

    expect($result->passed)->toBeTrue()
        ->and($result->details['code'])->toBe(552);
});

it('marks blocked/rejected connections invalid on 421/554', function (int $code) {
    $connector = new FakeSmtpConnector(smtpHappyPathQueue($code));
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx.example.com']);

    expect($result->passed)->toBeFalse()
        ->and($result->details['code'])->toBe($code);
})->with([421, 554]);

it('marks unrecognized codes as failed', function () {
    $connector = new FakeSmtpConnector(smtpHappyPathQueue(999));
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx.example.com']);

    expect($result->passed)->toBeFalse()
        ->and($result->message)->toContain('Unexpected SMTP response');
});

it('falls back to the next mx host when the first refuses the connection', function () {
    $connector = new FakeSmtpConnector(smtpHappyPathQueue(250), failOnOpenForHosts: ['mx1.example.com']);
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx1.example.com', 'mx2.example.com']);

    expect($result->passed)->toBeTrue()
        ->and($connector->openedHosts)->toBe(['mx1.example.com', 'mx2.example.com'])
        ->and($result->details['mx_host'])->toBe('mx2.example.com');
});

it('fails when every mx host refuses the connection', function () {
    $connector = new FakeSmtpConnector([], failOnOpenForHosts: ['mx1.example.com', 'mx2.example.com']);
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx1.example.com', 'mx2.example.com']);

    expect($result->passed)->toBeFalse()
        ->and($result->message)->toStartWith('All MX hosts failed')
        ->and($result->details['last_error'])->not->toBeEmpty();
});

it('interprets a negative EHLO response immediately without trying another host', function () {
    $connector = new FakeSmtpConnector([
        new SmtpResponse(220, 'mail.example.com ESMTP'),
        new SmtpResponse(421, 'Service not available'),
    ]);
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx1.example.com', 'mx2.example.com']);

    expect($result->passed)->toBeFalse()
        ->and($connector->openedHosts)->toBe(['mx1.example.com'])
        ->and($result->details['code'])->toBe(421);
});

it('forces catch_all to false when a later negative response interrupts a detected catch-all', function () {
    $connector = new FakeSmtpConnector([
        new SmtpResponse(220, 'mail.example.com ESMTP'),
        new SmtpResponse(250, 'Hello'),
        new SmtpResponse(250, 'OK'),
        new SmtpResponse(250, 'catch-all accepts everything'),
        new SmtpResponse(450, 'temporary failure'),
    ]);
    $checker = new SmtpChecker(new ValidatorConfig(), $connector);

    $result = $checker->check('user@example.com', ['mx.example.com']);

    expect($result->passed)->toBeTrue()
        ->and($result->details['code'])->toBe(450)
        ->and($result->details['catch_all'] ?? null)->not->toBeTrue();
});

<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Tests;

use Badrshs\EmailValidator\EmailValidatorServiceProvider;
use Badrshs\EmailValidator\Facades\EmailValidator;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [EmailValidatorServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['EmailValidator' => EmailValidator::class];
    }
}

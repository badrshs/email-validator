<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator;

use Badrshs\EmailValidator\Config\ValidatorConfig;
use Illuminate\Support\ServiceProvider;

final class EmailValidatorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/email-validator.php', 'email-validator');

        $this->app->singleton(EmailValidator::class, function ($app) {
            return new EmailValidator(ValidatorConfig::fromArray($app['config']->get('email-validator', [])));
        });

        $this->app->alias(EmailValidator::class, 'email-validator');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/email-validator.php' => config_path('email-validator.php'),
            ], 'email-validator-config');
        }
    }
}

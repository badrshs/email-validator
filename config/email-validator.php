<?php

return [
    'smtp_timeout' => env('EMAIL_VALIDATOR_SMTP_TIMEOUT', 10),
    'dummy_sender' => env('EMAIL_VALIDATOR_DUMMY_SENDER', 'verify@emailchecker.local'),
    'smtp_port' => env('EMAIL_VALIDATOR_SMTP_PORT', 25),
];

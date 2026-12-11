<?php

declare(strict_types=1);

use Sunmingyang\FilamentKit\Observability\SentryEventScrubber;

return [
    'dsn' => env('SENTRY_LARAVEL_DSN', env('SENTRY_DSN')),
    'release' => env('SENTRY_RELEASE'),
    'environment' => env('SENTRY_ENVIRONMENT', env('APP_ENV')),
    'sample_rate' => env('SENTRY_SAMPLE_RATE') === null ? 1.0 : (float) env('SENTRY_SAMPLE_RATE'),
    'traces_sample_rate' => env('SENTRY_TRACES_SAMPLE_RATE') === null ? null : (float) env('SENTRY_TRACES_SAMPLE_RATE'),
    'send_default_pii' => false,
    'before_send' => [SentryEventScrubber::class, 'beforeSend'],
    'before_send_transaction' => [SentryEventScrubber::class, 'beforeSend'],
    'ignore_transactions' => [
        '/up',
        '/^\/(horizon|telescope|log-viewer|_debugbar)(\/|$)/',
    ],
];

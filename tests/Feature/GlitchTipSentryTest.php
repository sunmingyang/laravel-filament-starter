<?php

declare(strict_types=1);

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Psr\Http\Message\ServerRequestInterface;
use Sentry\ClientBuilder;
use Sentry\Event;
use Sentry\Laravel\Http\LaravelRequestFetcher;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\HubInterface;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;
use Sunmingyang\FilamentKit\Observability\SentryEventScrubber;

it('configures sentry for glitchtip with pii disabled and scrubber attached', function (): void {
    expect(config('sentry.send_default_pii'))->toBeFalse()
        ->and(config('sentry.before_send'))->toBe([SentryEventScrubber::class, 'beforeSend'])
        ->and(config('sentry.before_send_transaction'))->toBe([SentryEventScrubber::class, 'beforeSend'])
        ->and(config('sentry.ignore_transactions'))->toContain('/up');
});

it('scrubs sensitive request fields and respects drop and strip path rules', function (): void {
    $event = Event::createEvent();
    $event->setRequest([
        'url' => 'https://console.example.test/admin/settings',
        'headers' => [
            'authorization' => 'Bearer top-secret',
            'cookie' => 'laravel_session=secret',
            'x-trace-id' => 'trace-123',
        ],
        'cookies' => [
            'session_token' => 'secret',
        ],
        'data' => [
            'password' => 'hunter2',
            'message_pusher_token' => 'tok-xyz',
            'api_key' => 'key-123',
            'entry_path' => 'admin',
        ],
    ]);

    $scrubbed = SentryEventScrubber::beforeSend($event);

    expect($scrubbed)->toBeInstanceOf(Event::class);
    $request = $scrubbed->getRequest();

    expect($request['headers']['authorization'])->toBe('[Filtered]')
        ->and($request['headers']['cookie'])->toBe('[Filtered]')
        ->and($request['headers']['x-trace-id'])->toBe('trace-123')
        ->and($request['cookies']['session_token'])->toBe('[Filtered]')
        ->and($request['data']['password'])->toBe('[Filtered]')
        ->and($request['data']['message_pusher_token'])->toBe('[Filtered]')
        ->and($request['data']['api_key'])->toBe('[Filtered]')
        ->and($request['data']['entry_path'])->toBe('admin');

    config(['filament-kit.sentry.strip_request_body_paths' => ['admin/login']]);
    $loginEvent = Event::createEvent();
    $loginEvent->setRequest([
        'url' => 'https://console.example.test/admin/login?token=abc',
        'data' => ['password' => 'hunter2'],
        'headers' => ['x-test' => '1'],
        'cookies' => ['sid' => '1'],
        'query_string' => 'token=abc',
    ]);
    $stripped = SentryEventScrubber::beforeSend($loginEvent);
    expect($stripped)->toBeInstanceOf(Event::class)
        ->and($stripped->getRequest())->not->toHaveKeys(['data', 'headers', 'cookies', 'query_string'])
        ->and($stripped->getRequest()['url'])->toBe('https://console.example.test/admin/login');

    config(['filament-kit.sentry.drop_paths' => ['up']]);
    $healthEvent = Event::createEvent();
    $healthEvent->setRequest(['url' => 'https://console.example.test/up']);
    expect(SentryEventScrubber::beforeSend($healthEvent))->toBeNull();
});

it('captures unhandled exceptions through Integration::handles and scrubs payload before transport', function (): void {
    $originalHub = SentrySdk::getCurrentHub();
    $originalRequest = app('request');

    $transport = new class implements TransportInterface
    {
        /** @var list<Event> */
        public array $events = [];

        public function send(Event $event): Result
        {
            $this->events[] = $event;

            return new Result(ResultStatus::success(), $event);
        }

        public function close(?int $timeout = null): Result
        {
            return new Result(ResultStatus::success());
        }
    };

    try {
        config(['sentry.dsn' => 'https://public@glitchtip.example.test/1']);

        app()->forgetInstance(ClientBuilder::class);
        app()->forgetInstance(HubInterface::class);

        $clientBuilder = app(ClientBuilder::class);
        $clientBuilder->setTransport($transport);

        /** @var HubInterface $registeredHub */
        $registeredHub = app(HubInterface::class);
        $integrations = $registeredHub->getClient()?->getOptions()->getIntegrations() ?? [];
        $clientBuilder->getOptions()->setIntegrations($integrations);

        $hub = new Hub($clientBuilder->getClient());
        app()->instance(HubInterface::class, $hub);
        SentrySdk::setCurrentHub($hub);

        $body = http_build_query([
            'password' => 'super-secret-password',
            'message_pusher_token' => 'push-secret-token',
            'note' => 'keep-me',
        ]);
        $request = Request::create(
            uri: '/ops/probe',
            method: 'POST',
            parameters: [
                'password' => 'super-secret-password',
                'message_pusher_token' => 'push-secret-token',
                'note' => 'keep-me',
            ],
            cookies: ['laravel_session' => 'session-cookie-value'],
            server: [
                'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
                'CONTENT_LENGTH' => (string) strlen($body),
            ],
            content: $body,
        );
        $request->headers->set('Authorization', 'Bearer jwt-secret');
        $request->headers->set('Cookie', 'laravel_session=session-cookie-value');
        $request->headers->set('X-Api-Token', 'custom-header-token');
        $request->headers->set('X-Trace-Id', 'trace-glitchtip-01');
        app()->instance('request', $request);
        app()->instance(
            LaravelRequestFetcher::CONTAINER_PSR7_INSTANCE_KEY,
            app(ServerRequestInterface::class),
        );

        app(ExceptionHandler::class)->report(new RuntimeException('glitchtip probe error'));

        expect($transport->events)->toHaveCount(1);

        $captured = $transport->events[0];
        $capturedRequest = $captured->getRequest();

        expect($captured->getExceptions()[0]->getValue())->toBe('glitchtip probe error')
            ->and($capturedRequest['cookies'] ?? null)->toBeNull()
            ->and($capturedRequest['headers']['authorization'] ?? null)->toBe('[Filtered]')
            ->and($capturedRequest['headers']['cookie'] ?? null)->toBe('[Filtered]')
            ->and($capturedRequest['headers']['x-api-token'] ?? null)->toBe('[Filtered]')
            ->and($capturedRequest['headers']['x-trace-id'] ?? null)->toBe(['trace-glitchtip-01'])
            ->and($capturedRequest['data']['password'] ?? null)->toBe('[Filtered]')
            ->and($capturedRequest['data']['message_pusher_token'] ?? null)->toBe('[Filtered]')
            ->and($capturedRequest['data']['note'] ?? null)->toBe('keep-me');
    } finally {
        app()->forgetInstance(LaravelRequestFetcher::CONTAINER_PSR7_INSTANCE_KEY);
        app()->instance('request', $originalRequest);
        app()->instance(HubInterface::class, $originalHub);
        SentrySdk::setCurrentHub($originalHub);
    }
});

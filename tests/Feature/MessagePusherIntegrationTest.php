<?php

declare(strict_types=1);

use App\Filament\Pages\ManageConsoleSettings;
use App\Models\User;
use App\Settings\ConsoleSettings;
use App\Support\OpsNotifier;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Sunmingyang\MessagePusher\Contracts\PushEndpointResolver;
use Sunmingyang\MessagePusher\Jobs\SendPushMessageJob;
use Sunmingyang\MessagePusher\Support\HostGuard;

afterEach(function (): void {
    HostGuard::resolveUsing(null);
});

it('defaults message pusher settings to null and skips dispatching when unconfigured', function (): void {
    Bus::fake();

    $settings = app(ConsoleSettings::class);
    $resolver = app(PushEndpointResolver::class);

    expect($settings->message_pusher_endpoint)->toBeNull()
        ->and($settings->message_pusher_token)->toBeNull()
        ->and($resolver->resolveWebhookUrl())->toBeNull()
        ->and(app(OpsNotifier::class)->alert('队列积压', '待处理消息积压'))->toBeFalse();

    Bus::assertNothingDispatched();
});

it('stores message pusher endpoint and token encrypted in database and resolves webhook url', function (): void {
    $settings = app(ConsoleSettings::class);
    $settings->message_pusher_endpoint = 'https://push.example.com/push/ops/';
    $settings->message_pusher_token = 'secret-push-token-999';
    $settings->save();

    $rawPayloads = DB::table('settings')
        ->where('group', 'console')
        ->whereIn('name', ['message_pusher_endpoint', 'message_pusher_token'])
        ->pluck('payload', 'name');

    expect($rawPayloads->get('message_pusher_endpoint'))
        ->not->toBeNull()
        ->not->toContain('push.example.com')
        ->and($rawPayloads->get('message_pusher_token'))
        ->not->toBeNull()
        ->not->toContain('secret-push-token-999');

    $fresh = app(ConsoleSettings::class);
    $fresh->refresh();

    expect($fresh->message_pusher_endpoint)->toBe('https://push.example.com/push/ops/')
        ->and($fresh->message_pusher_token)->toBe('secret-push-token-999')
        ->and(app(PushEndpointResolver::class)->resolveWebhookUrl())
        ->toBe('https://push.example.com/push/ops?token=secret-push-token-999');

    $fresh->message_pusher_endpoint = 'https://push.example.com/push/ops?group=sre';
    $fresh->save();

    expect(app(PushEndpointResolver::class)->resolveWebhookUrl())
        ->toBe('https://push.example.com/push/ops?group=sre&token=secret-push-token-999');

    $fresh->message_pusher_endpoint = 'https://push.example.com/push/ops/?next='.urlencode('https://a.com/').'#section';
    $fresh->save();

    expect(app(PushEndpointResolver::class)->resolveWebhookUrl())
        ->toBe('https://push.example.com/push/ops?next=https%3A%2F%2Fa.com%2F&token=secret-push-token-999#section');
});

it('validates public url guard on ManageConsoleSettings form and persists encrypted credentials', function (): void {
    $settings = app(ConsoleSettings::class);
    $settings->require_mfa = false;
    $settings->save();

    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin);

    foreach ([
        'http://127.0.0.1/push/ops',
        'http://100.64.0.1/push/ops',
        'http://localhost/push/ops',
        'ftp://push.example.com/push/ops',
    ] as $unsafeUrl) {
        Livewire::test(ManageConsoleSettings::class)
            ->fillForm([
                'message_pusher_endpoint' => $unsafeUrl,
                'message_pusher_token' => 'test-token',
            ])
            ->call('save')
            ->assertHasFormErrors(['message_pusher_endpoint']);
    }

    HostGuard::resolveUsing(static fn (string $host): array => $host === 'push.example.com' ? ['93.184.216.34'] : []);

    Livewire::test(ManageConsoleSettings::class)
        ->fillForm([
            'message_pusher_endpoint' => 'https://push.example.com/push/ops',
            'message_pusher_token' => 'livewire-secret-token',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $fresh = app(ConsoleSettings::class);
    $fresh->refresh();

    expect($fresh->message_pusher_endpoint)->toBe('https://push.example.com/push/ops')
        ->and($fresh->message_pusher_token)->toBe('livewire-secret-token');

    $rawTokenPayload = DB::table('settings')
        ->where('group', 'console')
        ->where('name', 'message_pusher_token')
        ->value('payload');

    expect($rawTokenPayload)->not->toContain('livewire-secret-token');
});

it('dispatches alert, notice, and digest messages via OpsNotifier with cooldown deduplication and async payload', function (): void {
    Bus::fake();

    $settings = app(ConsoleSettings::class);
    $settings->message_pusher_endpoint = 'https://push.example.com/push/ops';
    $settings->message_pusher_token = 'ops-token';
    $settings->save();

    $notifier = app(OpsNotifier::class);
    $expectedPrefix = sprintf('[%s][%s]', app()->environment(), config('app.name'));

    expect($notifier->alert(
        summary: '数据库连接池耗尽',
        description: '主库连接数达到 95%',
        content: '请及时排查慢查询',
        dedupKey: 'ops:db-pool-exhausted',
        cooldownSeconds: 600,
        url: 'https://status.example.com/incidents/42',
    ))->toBeTrue();

    expect($notifier->alert(
        summary: '数据库连接池耗尽',
        description: '主库连接数达到 95%',
        dedupKey: 'ops:db-pool-exhausted',
        cooldownSeconds: 600,
    ))->toBeFalse();

    expect($notifier->notice('发版完成', 'v1.2.3 已上线'))->toBeTrue();
    expect($notifier->digest('每日健康巡检', '所有队列与定时任务正常'))->toBeTrue();

    Bus::assertDispatchedTimes(SendPushMessageJob::class, 3);

    Bus::assertDispatched(SendPushMessageJob::class, static function (SendPushMessageJob $job) use ($expectedPrefix): bool {
        return ($job->payload['channel'] ?? null) === 'alert'
            && $job->url === 'https://push.example.com/push/ops?token=ops-token'
            && $job->payload['title'] === "{$expectedPrefix} 数据库连接池耗尽"
            && ($job->payload['async'] ?? null) === true
            && ($job->payload['url'] ?? null) === 'https://status.example.com/incidents/42';
    });

    Bus::assertDispatched(SendPushMessageJob::class, static function (SendPushMessageJob $job): bool {
        return ($job->payload['channel'] ?? null) === 'notice'
            && ($job->payload['async'] ?? null) === true;
    });

    Bus::assertDispatched(SendPushMessageJob::class, static function (SendPushMessageJob $job): bool {
        return ($job->payload['channel'] ?? null) === 'digest'
            && ($job->payload['async'] ?? null) === true;
    });
});

it('delivers SendPushMessageJob end-to-end with pinned public IP and async payload', function (): void {
    HostGuard::resolveUsing(static fn (string $host): array => $host === 'push.example.com' ? ['93.184.216.34'] : []);
    Http::fake(['*' => Http::response(['success' => true, 'message' => ''], 200)]);

    $settings = app(ConsoleSettings::class);
    $settings->message_pusher_endpoint = 'https://push.example.com/push/ops';
    $settings->message_pusher_token = 'e2e-token';
    $settings->save();

    expect(app(OpsNotifier::class)->alert('磁盘告警', '根分区使用率 92%'))->toBeTrue();

    Http::assertSent(static function ($request): bool {
        return $request->url() === 'https://push.example.com/push/ops?token=e2e-token'
            && $request['channel'] === 'alert'
            && $request['async'] === true
            && str_contains((string) $request['title'], '磁盘告警');
    });
});

it('falls back safely when description is omitted, app name is empty, or settings storage is unavailable', function (): void {
    Bus::fake();

    $settings = app(ConsoleSettings::class);
    $settings->message_pusher_endpoint = 'https://push.example.com/push/ops';
    $settings->message_pusher_token = 'fallback-token';
    $settings->save();

    config(['app.name' => '']);

    expect(app(OpsNotifier::class)->alert('单摘要告警'))->toBeTrue();

    Bus::assertDispatched(SendPushMessageJob::class, static function (SendPushMessageJob $job): bool {
        return $job->payload['title'] === sprintf('[%s][laravel-app] 单摘要告警', app()->environment())
            && $job->payload['description'] === '单摘要告警'
            && ($job->payload['async'] ?? null) === true;
    });

    DB::table('settings')
        ->where('group', 'console')
        ->where('name', 'message_pusher_token')
        ->update(['payload' => json_encode('corrupted-ciphertext')]);

    app()->forgetScopedInstances();

    expect(app(PushEndpointResolver::class)->resolveWebhookUrl())->toBeNull()
        ->and(app(OpsNotifier::class)->notice('解密失败降级'))->toBeFalse();

    Schema::drop('settings');
    app()->forgetScopedInstances();

    expect(app(PushEndpointResolver::class)->resolveWebhookUrl())->toBeNull()
        ->and(app(OpsNotifier::class)->digest('未迁移表降级'))->toBeFalse();
});

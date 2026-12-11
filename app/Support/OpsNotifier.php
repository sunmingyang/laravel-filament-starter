<?php

declare(strict_types=1);

namespace App\Support;

use Sunmingyang\MessagePusher\MessagePusherClient;
use Sunmingyang\MessagePusher\PushMessage;

/**
 * 标准运维告警样板：基于 PushMessage::forApp + 三通道分级 + 冷却去重 + 双端异步队列。
 */
final class OpsNotifier
{
    public function __construct(private readonly MessagePusherClient $client) {}

    public function alert(
        string $summary,
        string $description = '',
        string $content = '',
        ?string $dedupKey = null,
        int $cooldownSeconds = 600,
        ?string $url = null,
    ): bool {
        return $this->dispatchForChannel(
            channel: PushMessage::CHANNEL_ALERT,
            summary: $summary,
            description: $description,
            content: $content,
            dedupKey: $dedupKey,
            cooldownSeconds: $cooldownSeconds,
            url: $url,
        );
    }

    public function notice(
        string $summary,
        string $description = '',
        string $content = '',
        ?string $dedupKey = null,
        int $cooldownSeconds = 300,
        ?string $url = null,
    ): bool {
        return $this->dispatchForChannel(
            channel: PushMessage::CHANNEL_NOTICE,
            summary: $summary,
            description: $description,
            content: $content,
            dedupKey: $dedupKey,
            cooldownSeconds: $cooldownSeconds,
            url: $url,
        );
    }

    public function digest(
        string $summary,
        string $description = '',
        string $content = '',
        ?string $dedupKey = null,
        int $cooldownSeconds = 3600,
        ?string $url = null,
    ): bool {
        return $this->dispatchForChannel(
            channel: PushMessage::CHANNEL_DIGEST,
            summary: $summary,
            description: $description,
            content: $content,
            dedupKey: $dedupKey,
            cooldownSeconds: $cooldownSeconds,
            url: $url,
        );
    }

    private function dispatchForChannel(
        string $channel,
        string $summary,
        string $description,
        string $content,
        ?string $dedupKey,
        int $cooldownSeconds,
        ?string $url,
    ): bool {
        $env = trim((string) app()->environment());
        $appName = trim((string) config('app.name'));
        $resolvedDescription = trim($description) === '' && trim($content) === '' ? $summary : $description;

        $message = PushMessage::forApp(
            env: $env !== '' ? $env : 'production',
            app: $appName !== '' ? $appName : 'laravel-app',
            summary: $summary,
            description: $resolvedDescription,
            content: $content,
        )
            ->withChannel($channel)
            ->withExtra(['async' => true]);

        if ($url !== null && trim($url) !== '') {
            $message = $message->withUrl(trim($url));
        }

        if ($dedupKey !== null && trim($dedupKey) !== '' && $cooldownSeconds > 0) {
            return $this->client->dispatchWithCooldown(trim($dedupKey), $cooldownSeconds, $message);
        }

        return $this->client->dispatch($message);
    }
}

<?php

declare(strict_types=1);

namespace App\Settings;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Spatie\LaravelSettings\Settings;
use Sunmingyang\FilamentKit\Contracts\ConsoleGuardSettings;
use Sunmingyang\FilamentKit\Contracts\ObservabilitySettings;

class ConsoleSettings extends Settings implements ConsoleGuardSettings, ObservabilitySettings
{
    public string $entry_path = 'admin';

    public ?string $allowed_host = null;

    public bool $require_mfa = true;

    public bool $environment_indicator_enabled = true;

    public ?string $telescope_enabled_until = null;

    public ?string $message_pusher_endpoint = null;

    public ?string $message_pusher_token = null;

    public static function group(): string
    {
        return 'console';
    }

    /**
     * @return array<int, string>
     */
    public static function encrypted(): array
    {
        return [
            'message_pusher_endpoint',
            'message_pusher_token',
        ];
    }

    public function entryPath(): string
    {
        return $this->entry_path;
    }

    public function allowedHost(): ?string
    {
        return $this->allowed_host;
    }

    public function isMfaRequired(): bool
    {
        return $this->require_mfa;
    }

    public function isEnvironmentIndicatorEnabled(): bool
    {
        return $this->environment_indicator_enabled;
    }

    public function telescopeEnabledUntil(): ?DateTimeInterface
    {
        if ($this->telescope_enabled_until === null || trim($this->telescope_enabled_until) === '') {
            return null;
        }

        return Carbon::parse($this->telescope_enabled_until);
    }
}

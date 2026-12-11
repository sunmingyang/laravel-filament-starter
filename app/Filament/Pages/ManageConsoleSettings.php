<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Settings\ConsoleSettings;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Sunmingyang\FilamentKit\Settings\ConsoleSettingsSchema;
use Sunmingyang\MessagePusher\Support\PublicUrlGuard;

class ManageConsoleSettings extends SettingsPage
{
    protected static string $settings = ConsoleSettings::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 900;

    public static function getNavigationLabel(): string
    {
        return __('后台安全与观测设置');
    }

    public function getTitle(): string
    {
        return __('后台安全与观测设置');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('系统设置');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public function form(Schema $schema): Schema
    {
        $trimToNull = static fn (?string $state): ?string => ($trimmed = trim((string) $state)) !== '' ? $trimmed : null;

        return $schema->components([
            ...ConsoleSettingsSchema::make(static fn () => app(ConsoleSettings::class)->telescopeEnabledUntil()),
            Section::make(__('消息推送（message-pusher）'))
                ->description(__('告警与运维通知推送通道配置（加密存储于数据库，严禁写入 .env）'))
                ->icon('heroicon-o-bell-alert')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('message_pusher_endpoint')
                            ->label(__('推送端点 URL'))
                            ->helperText(__('仅允许可解析的公网 http/https 地址，例如 https://push.example.com/push/<username>'))
                            ->placeholder('https://push.example.com/push/ops')
                            ->maxLength(512)
                            ->nullable()
                            ->dehydrateStateUsing($trimToNull)
                            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                                if ($value === null || trim((string) $value) === '') {
                                    return;
                                }

                                if (! PublicUrlGuard::isPublicHttpUrl(trim((string) $value))) {
                                    $fail(__('推送端点必须为可解析的公网 http/https URL，禁止内网、回环或保留地址。'));
                                }
                            }),
                        TextInput::make('message_pusher_token')
                            ->label(__('推送 Token'))
                            ->helperText(__('加密存储于数据库；与端点同时配置后自动生效'))
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->nullable()
                            ->dehydrateStateUsing($trimToNull),
                    ]),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('enableTelescopeWindow')
                ->label('临时开启 Telescope（30 分钟）')
                ->icon('heroicon-o-play')
                ->color('warning')
                ->action(function (): void {
                    $settings = app(ConsoleSettings::class);
                    $settings->telescope_enabled_until = now()->addMinutes(30)->toIso8601String();
                    $settings->save();

                    Notification::make()
                        ->title('已临时开启生产 Telescope 采集（30 分钟后自动关闭）')
                        ->success()
                        ->send();
                }),
            Action::make('disableTelescopeWindow')
                ->label('立即关闭 Telescope')
                ->icon('heroicon-o-stop')
                ->color('gray')
                ->action(function (): void {
                    $settings = app(ConsoleSettings::class);
                    $settings->telescope_enabled_until = null;
                    $settings->save();

                    Notification::make()
                        ->title('已关闭生产 Telescope 采集')
                        ->success()
                        ->send();
                }),
        ];
    }
}

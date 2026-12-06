<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Settings\ConsoleSettings;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Schema;
use Sunmingyang\FilamentKit\Settings\ConsoleSettingsSchema;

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
        return $schema->components(
            ConsoleSettingsSchema::make(static fn () => app(ConsoleSettings::class)->telescopeEnabledUntil()),
        );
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

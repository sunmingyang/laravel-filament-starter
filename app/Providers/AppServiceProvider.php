<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Settings\ConsoleSettings;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkeys;
use Opcodes\LogViewer\Facades\LogViewer;
use Sunmingyang\FilamentKit\Contracts\ConsoleGuardSettings;
use Sunmingyang\FilamentKit\Contracts\ObservabilitySettings;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ConsoleGuardSettings::class, ConsoleSettings::class);
        $this->app->bind(ObservabilitySettings::class, ConsoleSettings::class);
    }

    public function boot(): void
    {
        Passkeys::ignoreRoutes();
        Passkeys::authorizeLoginUsing(static fn (Request $request, PasskeyUser $user): bool => $user instanceof User);

        LogViewer::auth(static fn (Request $request): bool => (bool) $request->user()?->isSuperAdmin());
    }
}

<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Settings\ConsoleSettings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkeys;
use Opcodes\LogViewer\Facades\LogViewer;
use PDOException;
use Spatie\LaravelSettings\Exceptions\MissingSettings;
use Sunmingyang\FilamentKit\Contracts\ConsoleGuardSettings;
use Sunmingyang\FilamentKit\Contracts\ObservabilitySettings;
use Sunmingyang\MessagePusher\Contracts\PushEndpointResolver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ConsoleGuardSettings::class, ConsoleSettings::class);
        $this->app->bind(ObservabilitySettings::class, ConsoleSettings::class);
        $this->app->bind(PushEndpointResolver::class, static fn (): PushEndpointResolver => new class implements PushEndpointResolver
        {
            public function resolveWebhookUrl(?string $channel = null): ?string
            {
                try {
                    $settings = app(ConsoleSettings::class);
                    $endpoint = trim((string) ($settings->message_pusher_endpoint ?? ''));
                    $token = trim((string) ($settings->message_pusher_token ?? ''));
                } catch (QueryException|PDOException|MissingSettings|DecryptException $e) {
                    Log::warning('message_pusher.settings_unavailable', [
                        'error' => $e->getMessage(),
                    ]);

                    return null;
                }

                if ($endpoint === '' || $token === '') {
                    return null;
                }

                [$withoutFragment, $fragment] = array_pad(explode('#', $endpoint, 2), 2, null);
                [$pathPart, $queryPart] = array_pad(explode('?', $withoutFragment, 2), 2, null);

                $base = rtrim($pathPart, '/');
                $query = [];
                if ($queryPart !== null && $queryPart !== '') {
                    parse_str($queryPart, $query);
                }
                $query['token'] = $token;

                $resolved = $base.'?'.http_build_query($query);

                return $fragment !== null ? $resolved.'#'.$fragment : $resolved;
            }
        });
    }

    public function boot(): void
    {
        Passkeys::ignoreRoutes();
        Passkeys::authorizeLoginUsing(static fn (Request $request, PasskeyUser $user): bool => $user instanceof User);

        LogViewer::auth(static fn (Request $request): bool => (bool) $request->user()?->isSuperAdmin());
    }
}

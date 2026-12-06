<?php

declare(strict_types=1);

use App\Filament\Pages\ManageConsoleSettings;
use App\Models\User;
use App\Settings\ConsoleSettings;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Sunmingyang\FilamentKit\Contracts\ConsoleGuardSettings;
use Sunmingyang\FilamentKit\Contracts\ObservabilitySettings;
use Sunmingyang\FilamentKit\Observability\TelescopeGate;

it('resolves db-backed console settings through kit contracts', function () {
    $guard = app(ConsoleGuardSettings::class);
    $obs = app(ObservabilitySettings::class);

    expect($guard->entryPath())->toBe('admin')
        ->and($guard->allowedHost())->toBeNull()
        ->and($guard->isMfaRequired())->toBeTrue()
        ->and($obs->isEnvironmentIndicatorEnabled())->toBeTrue()
        ->and($obs->telescopeEnabledUntil())->toBeNull();
});

it('enforces console host isolation and injects dynamic passkey rp id', function () {
    $settings = app(ConsoleSettings::class);
    $settings->allowed_host = 'ops.example.test';
    $settings->save();

    $this->get('https://evil.example.test/admin/login')->assertNotFound();

    $this->get('https://ops.example.test/admin/login')->assertOk();

    expect(config('passkeys.relying_party_id'))->toBe('ops.example.test')
        ->and(config('passkeys.relying_party.id'))->toBe('ops.example.test');
});

it('enforces dynamic mfa redirect when require_mfa is enabled and allows access when disabled', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertRedirect('/admin/multi-factor-authentication/set-up');

    $settings = app(ConsoleSettings::class);
    $settings->require_mfa = false;
    $settings->save();

    $zhResponse = $this->actingAs($admin)
        ->withCookie('locale', 'zh_CN')
        ->get('/admin');

    $zhResponse->assertOk()
        ->assertSee('测试环境', false)
        ->assertSee('搜索菜单', false)
        ->assertSee('fk-palette-dialog', false);

    $enResponse = $this->actingAs($admin)
        ->withCookie('locale', 'en')
        ->get('/admin');

    $enResponse->assertOk()
        ->assertSee('Staging', false)
        ->assertSee('Search menu', false);
});

it('allows super admin to manage console settings and toggle 30-minute production telescope window while blocking regular users', function () {
    $settings = app(ConsoleSettings::class);
    $settings->require_mfa = false;
    $settings->save();

    $regular = User::factory()->create(['is_super_admin' => false]);
    $admin = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($regular)->get(ManageConsoleSettings::getUrl())->assertForbidden();

    $this->actingAs($admin);
    Livewire::test(ManageConsoleSettings::class)
        ->assertOk()
        ->callAction('enableTelescopeWindow')
        ->assertNotified();

    $fresh = app(ConsoleSettings::class);
    $fresh->refresh();

    expect($fresh->telescope_enabled_until)->not->toBeNull()
        ->and(TelescopeGate::shouldEnableRecording('production', $fresh->telescopeEnabledUntil()))->toBeTrue();

    Livewire::test(ManageConsoleSettings::class)
        ->callAction('disableTelescopeWindow')
        ->assertNotified();

    $fresh->refresh();
    expect($fresh->telescope_enabled_until)->toBeNull()
        ->and(TelescopeGate::shouldEnableRecording('production', $fresh->telescopeEnabledUntil()))->toBeFalse();
});

it('restricts horizon, telescope, and log viewer gates strictly to super admins', function () {
    $regular = User::factory()->create(['is_super_admin' => false]);
    $admin = User::factory()->create(['is_super_admin' => true]);

    expect(Gate::forUser($admin)->allows('viewHorizon'))->toBeTrue()
        ->and(Gate::forUser($regular)->allows('viewHorizon'))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('viewTelescope'))->toBeTrue()
        ->and(Gate::forUser($regular)->allows('viewTelescope'))->toBeFalse();

    $this->get('/log-viewer')->assertStatus(403);
    $this->actingAs($regular)->get('/log-viewer')->assertStatus(403);
    $this->actingAs($admin)->get('/log-viewer')->assertOk();
    $this->actingAs($regular)->get('/horizon')->assertStatus(403);
    expect($this->actingAs($regular)->get('/telescope')->getStatusCode())->toBeIn([403, 404]);
});

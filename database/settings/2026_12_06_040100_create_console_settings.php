<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('console.entry_path', 'admin');
        $this->migrator->add('console.allowed_host', null);
        $this->migrator->add('console.require_mfa', true);
        $this->migrator->add('console.environment_indicator_enabled', true);
        $this->migrator->add('console.telescope_enabled_until', null);
    }
};

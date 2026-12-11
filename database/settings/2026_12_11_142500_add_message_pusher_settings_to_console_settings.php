<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->addEncrypted('console.message_pusher_endpoint', null);
        $this->migrator->addEncrypted('console.message_pusher_token', null);
    }
};

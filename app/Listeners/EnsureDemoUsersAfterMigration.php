<?php

namespace App\Listeners;

use App\Services\DemoUserService;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\Log;

class EnsureDemoUsersAfterMigration
{
    public function __construct(private DemoUserService $demoUserService) {}

    public function handle(MigrationsEnded $event): void
    {
        if (! app()->environment('local')) {
            return;
        }

        if (app()->runningUnitTests()) {
            return;
        }

        if ($this->demoUserService->demoUsersPresent()) {
            return;
        }

        $this->demoUserService->ensureDemoUsersExist();

        Log::info('Comptes démo recréés automatiquement après migration.');
    }
}

<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\DemoUserService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthDiagnosticCommand extends Command
{
    protected $signature = 'auth:diagnose
                            {email? : Email à tester (optionnel)}
                            {--password=password : Mot de passe à tester}
                            {--fix : Recréer automatiquement les comptes de démonstration manquants}';

    protected $description = 'Diagnostique la connexion : base de données, sessions, hash mot de passe et Auth::attempt';

    public function __construct(private DemoUserService $demoUserService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->components->info('Diagnostic authentification AutoShare');

        $db = config('database.connections.'.config('database.default').'.database');
        $this->components->twoColumnDetail('Base utilisée', $db.' @ '.config('database.connections.'.config('database.default').'.host'));
        $this->components->twoColumnDetail('Tests PHPUnit', 'autoshare_test (phpunit.xml — base séparée)');

        if (file_exists(base_path('bootstrap/cache/config.php'))) {
            $this->components->warn('config:cache actif — en local, préférez php artisan config:clear');
        }

        if (! $this->checkDatabase()) {
            return self::FAILURE;
        }

        $this->checkSessions();

        if ($this->option('fix')) {
            $this->demoUserService->ensureDemoUsersExist();
            $this->components->info('Comptes de démonstration synchronisés (--fix).');
        }

        $userCount = User::count();
        $this->components->twoColumnDetail('Utilisateurs en base', (string) $userCount);

        $email = $this->argument('email');
        $allSeedOk = true;

        if ($email) {
            $allSeedOk = $this->diagnoseUser($email, (string) $this->option('password'));
        } else {
            foreach (['admin@exemple.com', 'gestionnaire@exemple.com', 'client@exemple.com'] as $seedEmail) {
                if (! $this->diagnoseUser($seedEmail, 'password')) {
                    $allSeedOk = false;
                }
            }
        }

        if (! $allSeedOk) {
            $this->components->error('Comptes de démonstration manquants ou mot de passe invalide.');
            $this->warn('Exécutez : php artisan auth:diagnose --fix');

            return self::FAILURE;
        }

        $this->components->info('Diagnostic terminé — connexion navigateur possible avec les comptes seed.');

        return self::SUCCESS;
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();
            $this->components->twoColumnDetail('Connexion MySQL', '<fg=green>OK</>');

            return true;
        } catch (\Throwable $exception) {
            $this->components->twoColumnDetail('Connexion MySQL', '<fg=red>ÉCHEC</>');
            $this->error($exception->getMessage());
            $this->warn('Exécutez : /opt/lampp/bin/mysql -u root < database/setup-mysql.sql');

            return false;
        }
    }

    private function checkSessions(): void
    {
        $driver = config('session.driver');

        if ($driver !== 'database') {
            $this->components->twoColumnDetail('Session driver', $driver);

            return;
        }

        try {
            $count = DB::table(config('session.table', 'sessions'))->count();
            $this->components->twoColumnDetail('Table sessions', "<fg=green>OK</> ({$count} entrées)");
        } catch (\Throwable $exception) {
            $this->components->twoColumnDetail('Table sessions', '<fg=red>INACCESSIBLE</>');
            $this->error($exception->getMessage());
        }
    }

    private function diagnoseUser(string $email, string $password): bool
    {
        $this->newLine();
        $this->line("<fg=cyan>Utilisateur : {$email}</>");

        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->components->twoColumnDetail('  Existe en base', '<fg=red>NON</>');

            return false;
        }

        $this->components->twoColumnDetail('  ID', (string) $user->id);
        $this->components->twoColumnDetail('  Nom', $user->name);
        $this->components->twoColumnDetail('  Rôle', $user->role->value);
        $this->components->twoColumnDetail('  Compte actif', $user->is_active ? 'oui' : 'non');
        $this->components->twoColumnDetail('  Email vérifié', $user->hasVerifiedEmail() ? 'oui' : 'non');
        $this->components->twoColumnDetail('  2FA activé', $user->two_factor_enabled ? 'oui' : 'non');

        $hashOk = Hash::check($password, $user->getAuthPassword());
        $this->components->twoColumnDetail('  Hash::check()', $hashOk ? '<fg=green>OK</>' : '<fg=red>ÉCHEC</>');

        $attemptOk = Auth::attempt(['email' => $email, 'password' => $password]);
        $this->components->twoColumnDetail('  Auth::attempt()', $attemptOk ? '<fg=green>OK</>' : '<fg=red>ÉCHEC</>');

        if ($attemptOk) {
            Auth::logout();
        }

        return $hashOk && $attemptOk;
    }
}

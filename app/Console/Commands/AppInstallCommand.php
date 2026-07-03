<?php

namespace App\Console\Commands;

use App\Services\DemoUserService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use PDO;
use PDOException;

class AppInstallCommand extends Command
{
    protected $signature = 'app:install {--fresh : Réinitialiser la base avec migrate:fresh --seed}';

    protected $description = 'Installation complète : clé, base de données, migrations, seeders et lien storage';

    public function handle(): int
    {
        if (! file_exists(base_path('.env'))) {
            if (! file_exists(base_path('.env.example'))) {
                $this->components->error('Fichier .env.example introuvable.');

                return self::FAILURE;
            }

            copy(base_path('.env.example'), base_path('.env'));
            $this->components->info('Fichier .env créé depuis .env.example.');
        }

        Artisan::call('config:clear');

        if (empty(config('app.key'))) {
            Artisan::call('key:generate', ['--force' => true]);
            $this->components->info(trim(Artisan::output()));
        }

        $this->ensureDatabaseExists();

        if ($this->option('fresh')) {
            Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
        } else {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);
        }

        $this->line(trim(Artisan::output()));

        app(DemoUserService::class)->ensureDemoUsersExist();

        Artisan::call('storage:link');
        $this->line(trim(Artisan::output()));

        $this->components->info('Installation terminée avec succès.');

        return self::SUCCESS;
    }

    private function ensureDatabaseExists(): void
    {
        if (config('database.default') !== 'mysql') {
            return;
        }

        $database = config('database.connections.mysql.database');

        if (empty($database)) {
            return;
        }

        try {
            $pdo = new PDO(
                sprintf(
                    'mysql:host=%s;port=%s',
                    config('database.connections.mysql.host'),
                    config('database.connections.mysql.port')
                ),
                config('database.connections.mysql.username'),
                config('database.connections.mysql.password'),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );

            $pdo->exec(sprintf(
                'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                str_replace('`', '``', $database)
            ));

            $this->components->info("Base de données [{$database}] prête.");
        } catch (PDOException $exception) {
            $this->components->warn('Connexion MySQL impossible : '.$exception->getMessage());
            $this->components->info('Tentative de démarrage MariaDB locale…');

            $startScript = base_path('scripts/start-mariadb.sh');
            if (is_file($startScript)) {
                exec('bash '.escapeshellarg($startScript).' 2>&1', $output, $code);
                foreach ($output as $line) {
                    $this->line($line);
                }

                if ($code === 0) {
                    try {
                        $pdo = new PDO(
                            sprintf(
                                'mysql:host=%s;port=%s',
                                config('database.connections.mysql.host'),
                                config('database.connections.mysql.port')
                            ),
                            config('database.connections.mysql.username'),
                            config('database.connections.mysql.password'),
                            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                        );
                        $pdo->exec(sprintf(
                            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                            str_replace('`', '``', $database)
                        ));
                        $this->components->info("Base de données [{$database}] prête.");

                        return;
                    } catch (PDOException $retry) {
                        $exception = $retry;
                    }
                }
            }

            $this->components->error('Connexion MySQL impossible : '.$exception->getMessage());
            $this->components->warn('Démarrez MariaDB : bash scripts/start-mariadb.sh');
            $this->components->warn('Puis configurez la base : bash scripts/setup-database.sh');
            $this->components->warn('Identifiants par défaut : autoshare / autoshare (base : autoshare)');

            throw $exception;
        }
    }
}

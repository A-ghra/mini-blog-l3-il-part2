<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class StorageLinkCommand extends Command
{
    protected $signature = 'storage:link
                            {--relative : Create the symbolic link using relative paths}
                            {--force : Recreate existing symbolic links}';

    protected $description = 'Create the symbolic links configured for the application';

    public function handle(): int
    {
        $target = storage_path('app/public');
        $link = public_path('storage');

        if (! File::isDirectory($target)) {
            File::makeDirectory($target, 0755, true);
        }

        if (file_exists($link)) {
            $pointsToTarget = is_link($link) && realpath($link) === realpath($target);

            if ($pointsToTarget && ! $this->option('force')) {
                $this->components->info('The [public/storage] link already exists.');

                return self::SUCCESS;
            }

            if ($this->option('force') || ! $pointsToTarget) {
                if (is_link($link)) {
                    @unlink($link);
                } elseif (File::isDirectory($link)) {
                    File::deleteDirectory($link);
                } else {
                    @unlink($link);
                }
            }
        }

        if (file_exists($link)) {
            $this->components->info('The [public/storage] link already exists.');

            return self::SUCCESS;
        }

        $this->laravel->make('files')->link(
            $target,
            $link,
            $this->option('relative')
        );

        $this->components->info('The [public/storage] link has been connected to [storage/app/public].');

        return self::SUCCESS;
    }
}

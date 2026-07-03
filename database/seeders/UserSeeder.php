<?php

namespace Database\Seeders;

use App\Services\DemoUserService;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        app(DemoUserService::class)->ensureDemoUsersExist();
    }
}

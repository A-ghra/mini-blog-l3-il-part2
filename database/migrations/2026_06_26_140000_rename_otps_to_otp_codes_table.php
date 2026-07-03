<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('otps') && ! Schema::hasTable('otp_codes')) {
            Schema::rename('otps', 'otp_codes');
        }

        if (Schema::hasTable('otp_codes')) {
            DB::statement('ALTER TABLE otp_codes MODIFY code VARCHAR(255) NOT NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('otp_codes')) {
            DB::statement('ALTER TABLE otp_codes MODIFY code VARCHAR(6) NOT NULL');
            Schema::rename('otp_codes', 'otps');
        }
    }
};

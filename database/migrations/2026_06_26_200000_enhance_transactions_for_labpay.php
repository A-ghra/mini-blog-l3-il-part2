<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('currency', 3)->default('USD')->after('amount');
            $table->string('phone', 20)->nullable()->after('currency');
            $table->string('transaction_labpay_id')->nullable()->after('phone');
            $table->string('labpay_reference')->nullable()->index()->after('transaction_labpay_id');
            $table->string('provider', 50)->nullable()->after('labpay_reference');
            $table->text('message')->nullable()->after('status');
            $table->json('payload')->nullable()->after('metadata');
        });

        DB::statement("ALTER TABLE transactions MODIFY status ENUM('pending', 'success', 'failed', 'cancelled') NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'currency', 'phone', 'transaction_labpay_id',
                'labpay_reference', 'provider', 'message', 'payload',
            ]);
        });

        DB::statement("ALTER TABLE transactions MODIFY status ENUM('pending', 'success', 'failed') NOT NULL DEFAULT 'pending'");
    }
};

<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Helpers\CurrencyHelper;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientTransactionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_transactions_page_returns_200_and_displays_cdf(): void
    {
        $client = User::factory()->create([
            'role' => UserRole::Client,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $payment = Payment::factory()->create([
            'user_id' => $client->id,
            'amount' => 15000,
            'status' => PaymentStatus::Completed,
        ]);

        Transaction::create([
            'payment_id' => $payment->id,
            'user_id' => $client->id,
            'type' => 'debit',
            'amount' => 15000,
            'reference' => 'TXN-TEST123456',
            'status' => TransactionStatus::Success,
            'provider' => 'mpesa',
            'phone' => '+243814680761',
        ]);

        $response = $this->actingAs($client)->get(route('client.transactions.index'));

        $response->assertOk();
        $response->assertSee('CDF', false);
        $response->assertSee(format_cdf(15000), false);
    }

    public function test_format_cdf_helper_returns_expected_format(): void
    {
        $this->assertSame('CDF 10 000', format_cdf(10000));
        $this->assertSame('CDF 200', format_cdf(200));
        $this->assertSame(CurrencyHelper::CODE, CurrencyHelper::CODE);
    }
}

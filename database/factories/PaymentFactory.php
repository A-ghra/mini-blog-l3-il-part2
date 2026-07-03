<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'reference' => 'LP-'.strtoupper(Str::random(12)),
            'reservation_id' => Reservation::factory(),
            'user_id' => User::factory(),
            'amount' => fake()->randomFloat(2, 50, 300),
            'type' => 'deposit',
            'status' => PaymentStatus::Pending,
            'payment_method' => 'labpay',
            'labpay_reference' => 'LABPAY-'.strtoupper(Str::random(16)),
            'metadata' => ['phone' => \App\Support\LabPayOperator::REFERENCE_MPESA_PHONE_INTERNATIONAL],
        ];
    }
}

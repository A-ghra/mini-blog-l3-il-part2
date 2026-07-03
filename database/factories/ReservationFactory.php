<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Reservation> */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 day', '+10 days');
        $end = (clone $start)->modify('+'.fake()->numberBetween(1, 5).' days');
        $days = (int) $start->diff($end)->days + 1;
        $dailyRate = fake()->randomFloat(2, 30, 120);

        return [
            'reference' => 'RES-'.strtoupper(Str::random(8)),
            'vehicle_id' => Vehicle::factory(),
            'client_id' => User::factory(),
            'owner_id' => User::factory(),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'days' => $days,
            'daily_rate' => $dailyRate,
            'total_amount' => $dailyRate * $days,
            'deposit_amount' => fake()->randomFloat(2, 50, 200),
            'status' => ReservationStatus::Pending,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}

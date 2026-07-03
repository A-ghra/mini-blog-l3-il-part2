<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ContractAdminService
{
    public function __construct(
        private ActivityLogService $activityLogService,
        private ContractService $contractService
    ) {}

    public function create(array $data, User $admin): Contract
    {
        $reservation = $this->resolveReservation($data);

        if ($reservation->contract) {
            throw new \InvalidArgumentException('Cette réservation possède déjà un contrat.');
        }

        $contract = $this->contractService->generate($reservation);

        $contract->update([
            'content' => $data['content'] ?? $contract->content,
            'terms' => $data['terms'] ?? $contract->terms,
            'status' => $data['status'] ?? $contract->status,
        ]);

        $this->activityLogService->log(
            'contract_created',
            "Contrat {$contract->contract_number} créé par l'admin",
            $admin,
            'info',
            Contract::class,
            $contract->id
        );

        Log::info('Contrat créé par admin.', ['contract_number' => $contract->contract_number, 'admin_id' => $admin->id]);

        return $contract->fresh(['reservation.vehicle', 'reservation.client']);
    }

    public function update(Contract $contract, array $data, User $admin): Contract
    {
        $reservation = $contract->reservation;

        if ($reservation && ($data['start_date'] ?? $data['end_date'] ?? $data['total_amount'] ?? null)) {
            $start = isset($data['start_date']) ? Carbon::parse($data['start_date']) : $reservation->start_date;
            $end = isset($data['end_date']) ? Carbon::parse($data['end_date']) : $reservation->end_date;
            $days = $start->diffInDays($end) + 1;

            $reservation->update([
                'start_date' => $start,
                'end_date' => $end,
                'days' => $days,
                'total_amount' => $data['total_amount'] ?? ($reservation->daily_rate * $days),
            ]);
        }

        $contract->update([
            'content' => $data['content'] ?? $contract->content,
            'terms' => $data['terms'] ?? $contract->terms,
            'status' => $data['status'],
        ]);

        $this->activityLogService->log(
            'contract_updated',
            "Contrat {$contract->contract_number} modifié par l'admin",
            $admin,
            'info',
            Contract::class,
            $contract->id
        );

        Log::info('Contrat modifié par admin.', ['contract_number' => $contract->contract_number]);

        return $contract->fresh(['reservation.vehicle', 'reservation.client']);
    }

    public function delete(Contract $contract, User $admin): void
    {
        $number = $contract->contract_number;

        $this->activityLogService->log(
            'contract_deleted',
            "Contrat {$number} supprimé par l'admin",
            $admin,
            'warning',
            Contract::class,
            $contract->id
        );

        Log::warning('Contrat supprimé par admin.', ['contract_number' => $number, 'admin_id' => $admin->id]);

        $contract->delete();
    }

    private function resolveReservation(array $data): Reservation
    {
        if (! empty($data['reservation_id'])) {
            return Reservation::with('contract', 'vehicle')->findOrFail($data['reservation_id']);
        }

        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $days = $start->diffInDays($end) + 1;
        $dailyRate = $data['daily_rate'] ?? $vehicle->price_per_day;

        return Reservation::create([
            'reference' => 'RES-'.strtoupper(Str::random(8)),
            'vehicle_id' => $vehicle->id,
            'client_id' => $data['client_id'],
            'owner_id' => $vehicle->user_id,
            'start_date' => $start,
            'end_date' => $end,
            'days' => $days,
            'daily_rate' => $dailyRate,
            'total_amount' => $dailyRate * $days,
            'deposit_amount' => $vehicle->deposit_amount,
            'status' => \App\Enums\ReservationStatus::Pending,
        ]);
    }
}

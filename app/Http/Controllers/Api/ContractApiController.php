<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Contract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContractApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Contract::with(['reservation.vehicle', 'reservation.client']);

        if (! $request->user()->isAdmin() && ! $request->user()->isManager()) {
            $query->whereHas('reservation', function ($q) use ($request) {
                $q->where('client_id', $request->user()->id)
                    ->orWhere('owner_id', $request->user()->id);
            });
        }

        $contracts = $query->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return $this->paginated($contracts);
    }

    public function show(Request $request, Contract $contract): JsonResponse
    {
        $this->authorizeContract($request, $contract);

        return $this->success($contract->load(['reservation.vehicle', 'reservation.client', 'reservation.owner']));
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isManager(), 403);

        $validated = $request->validate([
            'reservation_id' => 'required|exists:reservations,id|unique:contracts,reservation_id',
            'content' => 'required|string',
            'terms' => 'nullable|string',
        ]);

        $contract = Contract::create([
            ...$validated,
            'contract_number' => 'CTR-API-'.strtoupper(uniqid()),
            'status' => 'draft',
        ]);

        return $this->success($contract, 'Contrat créé', 201);
    }

    public function update(Request $request, Contract $contract): JsonResponse
    {
        $this->authorizeContract($request, $contract);

        $contract->update($request->validate([
            'status' => 'sometimes|string',
            'owner_signature' => 'nullable|string',
            'client_signature' => 'nullable|string',
        ]));

        return $this->success($contract->fresh(), 'Contrat mis à jour');
    }

    public function destroy(Request $request, Contract $contract): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $contract->delete();

        return $this->success(null, 'Contrat supprimé');
    }

    private function authorizeContract(Request $request, Contract $contract): void
    {
        $r = $contract->reservation;
        abort_unless(
            $request->user()->isAdmin()
            || $request->user()->isManager()
            || $r->client_id === $request->user()->id
            || $r->owner_id === $request->user()->id,
            403
        );
    }
}

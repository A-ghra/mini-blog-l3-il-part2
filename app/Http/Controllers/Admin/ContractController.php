<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreContractRequest;
use App\Http\Requests\Admin\UpdateContractRequest;
use App\Models\Contract;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ContractAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function __construct(private ContractAdminService $contractAdminService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Contract::class);

        $contracts = Contract::with(['reservation.vehicle', 'reservation.client'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, function ($q, $s) {
                $q->where(function ($query) use ($s) {
                    $query->where('contract_number', 'like', "%{$s}%")
                        ->orWhereHas('reservation', fn ($r) => $r->where('reference', 'like', "%{$s}%")
                            ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$s}%")));
                });
            })
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.contracts.index', compact('contracts'));
    }

    public function create(): View
    {
        $this->authorize('create', Contract::class);

        $clients = User::where('role', 'client')->orWhere('role', 'admin')->orderBy('name')->get(['id', 'name', 'email']);
        $vehicles = Vehicle::with('brand')->orderBy('title')->get(['id', 'title', 'user_id', 'brand_id', 'price_per_day', 'deposit_amount']);
        $reservations = Reservation::with(['client', 'vehicle'])
            ->doesntHave('contract')
            ->latest()
            ->limit(30)
            ->get();

        return view('admin.contracts.create', compact('clients', 'vehicles', 'reservations'));
    }

    public function store(StoreContractRequest $request): RedirectResponse
    {
        $this->authorize('create', Contract::class);

        try {
            $contract = $this->contractAdminService->create($request->validated(), $request->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.contracts.show', $contract)
            ->with('success', 'Contrat créé avec succès.');
    }

    public function show(Contract $contract): View
    {
        $this->authorize('view', $contract);

        $contract->load(['reservation.vehicle.brand', 'reservation.client', 'reservation.owner']);

        return view('admin.contracts.show', compact('contract'));
    }

    public function edit(Contract $contract): View
    {
        $this->authorize('update', $contract);

        $contract->load(['reservation.vehicle', 'reservation.client']);

        return view('admin.contracts.edit', compact('contract'));
    }

    public function update(UpdateContractRequest $request, Contract $contract): RedirectResponse
    {
        $this->authorize('update', $contract);

        $this->contractAdminService->update($contract, $request->validated(), $request->user());

        return redirect()
            ->route('admin.contracts.show', $contract)
            ->with('success', 'Contrat mis à jour.');
    }

    public function destroy(Contract $contract): RedirectResponse
    {
        $this->authorize('delete', $contract);

        $this->contractAdminService->delete($contract, auth()->user());

        return redirect()
            ->route('admin.contracts.index')
            ->with('success', 'Contrat supprimé.');
    }
}

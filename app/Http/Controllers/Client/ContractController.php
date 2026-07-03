<?php

namespace App\Http\Controllers\Client;

use App\Events\ContractSigned;
use App\Http\Controllers\Controller;
use App\Models\Contract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContractController extends Controller
{
    public function index(): View
    {
        $contracts = Contract::whereHas('reservation', function ($q) {
            $q->where('client_id', auth()->id())
                ->orWhere('owner_id', auth()->id());
        })->with(['reservation.vehicle'])->latest()->paginate(10);

        return view('client.contracts.index', compact('contracts'));
    }

    public function show(Contract $contract): View
    {
        $this->authorizeContract($contract);
        $contract->load(['reservation.vehicle.brand', 'reservation.client', 'reservation.owner']);

        return view('client.contracts.show', compact('contract'));
    }

    public function sign(Request $request, Contract $contract): RedirectResponse
    {
        $this->authorizeContract($contract);

        $request->validate(['signature' => ['required', 'string', 'max:255']]);

        $reservation = $contract->reservation;
        $role = $reservation->client_id === auth()->id() ? 'client' : 'owner';

        if ($role === 'owner') {
            $contract->update(['owner_signature' => $request->signature, 'signed_at_owner' => now()]);
        } else {
            $contract->update(['client_signature' => $request->signature, 'signed_at_client' => now()]);
        }

        if ($contract->fresh()->isFullySigned()) {
            $contract->update(['status' => 'signed']);
            event(new ContractSigned($contract));
        }

        return back()->with('success', 'Signature enregistrée.');
    }

    public function download(Contract $contract): StreamedResponse
    {
        $this->authorizeContract($contract);

        abort_unless($contract->pdf_path && Storage::disk('public')->exists($contract->pdf_path), 404);

        return Storage::disk('public')->download($contract->pdf_path, $contract->contract_number.'.pdf');
    }

    private function authorizeContract(Contract $contract): void
    {
        $r = $contract->reservation;
        abort_unless(
            auth()->user()->isAdmin()
            || auth()->user()->isManager()
            || $r->client_id === auth()->id()
            || $r->owner_id === auth()->id(),
            403
        );
    }
}

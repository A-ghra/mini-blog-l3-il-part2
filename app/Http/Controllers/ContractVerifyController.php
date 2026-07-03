<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use Illuminate\View\View;

class ContractVerifyController extends Controller
{
    public function __invoke(Contract $contract): View
    {
        $contract->load(['reservation.vehicle', 'reservation.client', 'reservation.owner']);

        return view('public.contract-verify', compact('contract'));
    }
}

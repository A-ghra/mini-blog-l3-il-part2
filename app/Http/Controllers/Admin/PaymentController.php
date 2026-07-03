<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentRequest;
use App\Http\Requests\Admin\UpdatePaymentRequest;
use App\Http\Requests\Admin\UpdatePaymentStatusRequest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\PaymentAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private PaymentAdminService $paymentAdminService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        $payments = Payment::with(['user', 'reservation'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->search, function ($q, $s) {
                $q->where(function ($query) use ($s) {
                    $query->where('reference', 'like', "%{$s}%")
                        ->orWhere('labpay_reference', 'like', "%{$s}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")
                            ->orWhere('email', 'like', "%{$s}%"));
                });
            })
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Payment::count(),
            'completed' => Payment::where('status', PaymentStatus::Completed)->count(),
            'pending' => Payment::whereIn('status', [PaymentStatus::Pending, PaymentStatus::Processing])->count(),
            'failed' => Payment::where('status', PaymentStatus::Failed)->count(),
            'revenue' => Payment::where('status', PaymentStatus::Completed)->sum('amount'),
        ];

        return view('admin.payments.index', compact('payments', 'stats'));
    }

    public function create(): View
    {
        $this->authorize('create', Payment::class);

        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $reservations = Reservation::with('client')->latest()->limit(50)->get();

        return view('admin.payments.create', compact('users', 'reservations'));
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $this->authorize('create', Payment::class);

        $payment = $this->paymentAdminService->create($request->validated(), $request->user());

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with('success', 'Paiement créé avec succès.');
    }

    public function show(Payment $payment): View
    {
        $this->authorize('view', $payment);

        $payment->load(['user', 'reservation.vehicle', 'transactions']);

        return view('admin.payments.show', compact('payment'));
    }

    public function edit(Payment $payment): View
    {
        $this->authorize('update', $payment);

        $payment->load(['user', 'reservation']);
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $reservations = Reservation::with('client')->latest()->limit(50)->get();

        return view('admin.payments.edit', compact('payment', 'users', 'reservations'));
    }

    public function update(UpdatePaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $payment);

        $this->paymentAdminService->update($payment, $request->validated(), $request->user());

        return redirect()
            ->route('admin.payments.show', $payment)
            ->with('success', 'Paiement mis à jour.');
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $this->authorize('delete', $payment);

        $this->paymentAdminService->delete($payment, auth()->user());

        return redirect()
            ->route('admin.payments.index')
            ->with('success', 'Paiement supprimé.');
    }

    public function updateStatus(UpdatePaymentStatusRequest $request, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $payment);

        $status = PaymentStatus::from($request->validated('status'));

        try {
            $this->paymentAdminService->updateStatus($payment, $status, $request->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', 'Statut du paiement mis à jour.');
    }

    public function cancel(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $payment);

        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        try {
            $this->paymentAdminService->cancel($payment, $request->user(), $request->reason);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.payments.index')
            ->with('success', 'Paiement annulé.');
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentApiController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['user', 'reservation']);

        if (! $request->user()->isAdmin() && ! $request->user()->isManager()) {
            $query->where('user_id', $request->user()->id);
        }

        $payments = $query->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return $this->paginated($payments);
    }

    public function show(Request $request, Payment $payment): JsonResponse
    {
        $this->authorizePayment($request, $payment);

        return $this->success($payment->load(['user', 'reservation']));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reservation_id' => 'required|exists:reservations,id',
            'amount' => 'required|numeric|min:0',
            'type' => 'required|in:deposit,rental,refund,penalty',
        ]);

        $payment = Payment::create([
            ...$validated,
            'reference' => 'LP-'.strtoupper(uniqid()),
            'user_id' => $request->user()->id,
            'status' => 'pending',
            'payment_method' => 'labpay',
        ]);

        return $this->success($payment, 'Paiement créé', 201);
    }

    public function update(Request $request, Payment $payment): JsonResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isManager(), 403);

        $payment->update($request->validate([
            'status' => 'sometimes|string',
        ]));

        return $this->success($payment->fresh(), 'Paiement mis à jour');
    }

    public function destroy(Request $request, Payment $payment): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $payment->delete();

        return $this->success(null, 'Paiement supprimé');
    }

    private function authorizePayment(Request $request, Payment $payment): void
    {
        abort_unless(
            $request->user()->isAdmin()
            || $request->user()->isManager()
            || $payment->user_id === $request->user()->id,
            403
        );
    }
}

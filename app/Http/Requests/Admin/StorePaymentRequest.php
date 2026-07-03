<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'exists:users,id'],
            'reservation_id' => ['nullable', 'exists:reservations,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'type' => ['required', Rule::in(['deposit', 'rental', 'refund', 'penalty'])],
            'status' => ['required', Rule::enum(PaymentStatus::class)],
            'payment_method' => ['required', Rule::in(['labpay', 'mobile_money', 'cash', 'card', 'other'])],
            'labpay_reference' => ['nullable', 'string', 'max:255'],
        ];
    }
}

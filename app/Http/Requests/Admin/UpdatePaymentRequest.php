<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['sometimes', 'required', 'exists:users,id'],
            'reservation_id' => ['nullable', 'exists:reservations,id'],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'type' => ['sometimes', 'required', Rule::in(['deposit', 'rental', 'refund', 'penalty'])],
            'status' => ['sometimes', 'required', Rule::enum(PaymentStatus::class)],
            'payment_method' => ['sometimes', 'required', Rule::in(['labpay', 'mobile_money', 'cash', 'card', 'other'])],
            'labpay_reference' => ['nullable', 'string', 'max:255'],
        ];
    }
}

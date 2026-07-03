<?php

namespace App\Http\Requests\Client;

use App\Models\Reservation;
use App\Rules\LabPayPhoneRule;
use App\Services\LabPayPhoneService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class InitiatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('amount')) {
            $this->merge([
                'amount' => round((float) $this->input('amount'), 2),
            ]);
        }

        if ($this->has('phone') && is_string($this->phone)) {
            $this->merge([
                'phone' => LabPayPhoneService::sanitize($this->phone),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', new LabPayPhoneRule],
            'amount' => ['required', 'numeric', 'min:1'],
            'provider' => ['required', 'string', Rule::in(LabPayPhoneService::OPERATORS)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $reservation = $this->route('reservation');

            if (! $reservation instanceof Reservation || $validator->errors()->has('amount')) {
                return;
            }

            $amount = round((float) $this->input('amount'), 2);

            if (! $reservation->canPayAmount($amount)) {
                $validator->errors()->add('amount', $reservation->amountExceedsDepositMessage());
            }
        });
    }

    public function messages(): array
    {
        return [
            'phone.required' => LabPayPhoneService::INVALID_MESSAGE,
            'provider.required' => 'Sélectionnez un opérateur mobile money.',
            'provider.in' => 'Opérateur non supporté (M-Pesa, Orange Money, Airtel Money).',
            'amount.required' => 'Le montant est obligatoire.',
            'amount.min' => 'Le montant minimum est de 1 CDF.',
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => 'numéro de téléphone',
            'amount' => 'montant',
        ];
    }

    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        if ($key !== null) {
            return $validated;
        }

        $result = LabPayPhoneService::validateOrFail(
            $validated['phone'],
            $validated['provider'] ?? null
        );

        $validated['phone'] = $result['phone'];
        $validated['provider'] = $result['operator'];

        if (isset($validated['amount'])) {
            $validated['amount'] = round((float) $validated['amount'], 2);
        }

        return $validated;
    }
}

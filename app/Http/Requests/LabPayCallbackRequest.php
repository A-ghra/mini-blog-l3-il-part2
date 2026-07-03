<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LabPayCallbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reference' => ['nullable', 'string', 'max:255'],
            'labpay_reference' => ['nullable', 'string', 'max:255'],
            'orderNumber' => ['nullable', 'string', 'max:255'],
            'order_number' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'max:50'],
            'status_code' => ['nullable'],
            'results' => ['nullable', 'array'],
            'token' => ['nullable', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('order_number') && ! $this->has('orderNumber')) {
            $this->merge(['orderNumber' => $this->input('order_number')]);
        }
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $hasReference = $this->filled('reference')
                || $this->filled('labpay_reference')
                || $this->filled('orderNumber');

            if (! $hasReference) {
                $validator->errors()->add('reference', 'Référence LabPay ou numéro de commande requis.');
            }
        });
    }
}

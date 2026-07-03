<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'reservation_id' => ['nullable', 'exists:reservations,id'],
            'client_id' => ['required_without:reservation_id', 'nullable', 'exists:users,id'],
            'vehicle_id' => ['required_without:reservation_id', 'nullable', 'exists:vehicles,id'],
            'start_date' => ['required_without:reservation_id', 'nullable', 'date'],
            'end_date' => ['required_without:reservation_id', 'nullable', 'date', 'after_or_equal:start_date'],
            'daily_rate' => ['nullable', 'numeric', 'min:0'],
            'content' => ['nullable', 'string'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'pending_signatures', 'signed', 'cancelled'])],
        ];
    }
}

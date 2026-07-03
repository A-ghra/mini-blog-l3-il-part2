<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'content' => ['nullable', 'string'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'pending_signatures', 'signed', 'cancelled'])],
        ];
    }
}

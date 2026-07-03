<?php

namespace App\Rules;

use App\Exceptions\LabPayException;
use App\Services\LabPayPhoneService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RdcMobileOperatorPhone implements ValidationRule
{
    public function __construct(
        private ?string $operator = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            LabPayPhoneService::validateOrFail((string) $value, $this->operator);
        } catch (LabPayException) {
            $fail(LabPayPhoneService::INVALID_MESSAGE);
        }
    }
}

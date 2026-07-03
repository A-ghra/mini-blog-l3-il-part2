<?php

namespace App\Rules;

use App\Services\LabPayPhoneService;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Règle unique pour le téléphone LabPay — aucune limite max Laravel.
 */
class LabPayPhoneRule implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    protected array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail(LabPayPhoneService::INVALID_MESSAGE);

            return;
        }

        if (! LabPayPhoneService::validate($value, $this->data['provider'] ?? null)) {
            $fail(LabPayPhoneService::INVALID_MESSAGE);
        }
    }
}

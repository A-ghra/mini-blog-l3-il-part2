<?php

namespace App\Services;

class MailDeliveryResult
{
    public function __construct(
        public readonly bool $sent,
        public readonly ?string $error = null,
    ) {}

    public static function success(): self
    {
        return new self(sent: true);
    }

    public static function failure(string $error): self
    {
        return new self(sent: false, error: $error);
    }
}

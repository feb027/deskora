<?php

namespace App\Domain\Shared\Errors;

final class DomainError
{
    public function __construct(
        public string $code,
        public string $message,
        public array $details = []
    ) {}
}

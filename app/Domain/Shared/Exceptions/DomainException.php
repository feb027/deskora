<?php

namespace App\Domain\Shared\Exceptions;

use RuntimeException;

class DomainException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly string $domainCode,
        string $message = '',
        public readonly array $details = []
    ) {
        parent::__construct($message !== '' ? $message : $domainCode);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function fromCode(string $domainCode, array $details = [], string $message = ''): self
    {
        return new self($domainCode, $message, $details);
    }
}

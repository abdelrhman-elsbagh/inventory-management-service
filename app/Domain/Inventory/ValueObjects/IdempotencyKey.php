<?php

namespace App\Domain\Inventory\ValueObjects;

use Stringable;

final class IdempotencyKey implements Stringable
{
    private readonly string $value;

    public function __construct(string $value)
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('IdempotencyKey cannot be empty.');
        }

        $this->value = $trimmed;
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}


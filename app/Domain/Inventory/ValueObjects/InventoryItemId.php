<?php

namespace App\Domain\Inventory\ValueObjects;

use Stringable;

final class InventoryItemId implements Stringable
{
    public function __construct(private readonly int $value)
    {
        if ($this->value <= 0) {
            throw new \InvalidArgumentException('InventoryItemId must be a positive integer.');
        }
    }

    public function toInt(): int
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}


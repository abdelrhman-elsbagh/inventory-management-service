<?php

namespace App\Domain\Inventory\ValueObjects;

final class Quantity
{
    public function __construct(private readonly int $value)
    {
        if ($this->value < 0) {
            throw new \InvalidArgumentException('Quantity cannot be negative.');
        }
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function toInt(): int
    {
        return $this->value;
    }

    public function isZero(): bool
    {
        return $this->value === 0;
    }

    public function greaterThan(self $other): bool
    {
        return $this->value > $other->value;
    }

    public function add(self $other): self
    {
        return new self($this->value + $other->value);
    }

    public function subtract(self $other): self
    {
        $new = $this->value - $other->value;
        if ($new < 0) {
            throw new \InvalidArgumentException('Quantity cannot become negative.');
        }

        return new self($new);
    }
}


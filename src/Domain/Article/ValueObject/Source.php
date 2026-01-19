<?php

declare(strict_types=1);

namespace App\Domain\Article\ValueObject;

use App\Domain\Article\Exception\InvalidSourceException;

final readonly class Source
{
    private string $name;

    public function __construct(string $name)
    {
        $trimmedName = trim($name);

        if ($trimmedName === '') {
            throw new InvalidSourceException('Source name cannot be empty');
        }

        $this->name = $trimmedName;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function equals(Source $other): bool
    {
        return $this->name === $other->name;
    }
}

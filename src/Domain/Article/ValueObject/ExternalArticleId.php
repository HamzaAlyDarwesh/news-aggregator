<?php

declare(strict_types=1);

namespace App\Domain\Article\ValueObject;

use App\Domain\Article\Exception\InvalidExternalArticleIdException;

final readonly class ExternalArticleId
{
    private string $value;

    public function __construct(string $value)
    {
        $trimmedValue = trim($value);

        if ($trimmedValue === '') {
            throw new InvalidExternalArticleIdException('External article ID cannot be empty');
        }

        $this->value = $trimmedValue;
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(ExternalArticleId $other): bool
    {
        return $this->value === $other->value;
    }
}

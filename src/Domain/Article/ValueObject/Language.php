<?php

declare(strict_types=1);

namespace App\Domain\Article\ValueObject;

use App\Domain\Article\Exception\InvalidLanguageException;

final readonly class Language
{
    private string $code;

    public function __construct(string $code)
    {
        $lowerCode = strtolower(trim($code));

        if ($lowerCode === '') {
            throw new InvalidLanguageException('Language code cannot be empty');
        }

        if (!preg_match('/^[a-z]{2}(-[a-z]{2})?$/', $lowerCode)) {
            throw new InvalidLanguageException(
                sprintf('Invalid language code format: %s. Expected ISO-like format (e.g., "en", "en-us")', $code)
            );
        }

        $this->code = $lowerCode;
    }

    public function code(): string
    {
        return $this->code;
    }

    public function equals(Language $other): bool
    {
        return $this->code === $other->code;
    }
}

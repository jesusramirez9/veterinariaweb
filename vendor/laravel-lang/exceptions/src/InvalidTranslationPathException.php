<?php

declare(strict_types=1);

namespace LaravelLang\Exceptions;

use RuntimeException;

final class InvalidTranslationPathException extends RuntimeException
{
    public static function invalid(string $path): self
    {
        return new self("Invalid translation path [$path].");
    }

    public static function linked(string $path): self
    {
        return new self("Translation path [$path] must not pass through a filesystem link.");
    }

    public static function missingSource(string $path): self
    {
        return new self("Translation source [$path] must be a regular file.");
    }
}

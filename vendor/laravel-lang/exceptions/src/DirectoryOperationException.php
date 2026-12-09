<?php

declare(strict_types=1);

namespace LaravelLang\Exceptions;

use RuntimeException;

final class DirectoryOperationException extends RuntimeException
{
    public static function forCreation(string $path): self
    {
        return new self("Unable to create directory [$path].");
    }

    public static function forRemoval(string $path): self
    {
        return new self("Unable to remove directory [$path].");
    }

    public static function forLock(string $path): self
    {
        return new self("Unable to lock the directory using [$path].");
    }
}

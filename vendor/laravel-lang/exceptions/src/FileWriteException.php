<?php

declare(strict_types=1);

namespace LaravelLang\Exceptions;

use RuntimeException;
use Throwable;

final class FileWriteException extends RuntimeException
{
    public static function forPath(string $path, ?Throwable $previous = null): self
    {
        return new self("Unable to write the complete file [$path].", previous: $previous);
    }

    public static function forDirectory(string $path): self
    {
        return new self("Unable to create directory [$path].");
    }

    public static function forLock(string $path): self
    {
        return new self("Unable to lock the translation directory using [$path].");
    }
}

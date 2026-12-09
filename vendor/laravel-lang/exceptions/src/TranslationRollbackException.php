<?php

declare(strict_types=1);

namespace LaravelLang\Exceptions;

use RuntimeException;
use Throwable;

final class TranslationRollbackException extends RuntimeException
{
    /** @param list<string> $paths */
    public function __construct(array $paths, ?Throwable $previous = null)
    {
        parent::__construct('Unable to roll back translation paths [' . implode(', ', $paths) . '].', previous: $previous);
    }
}

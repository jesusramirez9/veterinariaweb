<?php

declare(strict_types=1);

namespace LaravelLang\Exceptions;

use Illuminate\Http\Client\RequestException;
use RuntimeException;

final class SourceDownloadException extends RuntimeException
{
    public static function invalidUrl(): self
    {
        return new self('URL must be an HTTP or HTTPS address.');
    }

    public static function requestFailed(RequestException $exception): self
    {
        return new self($exception->getMessage(), $exception->getCode(), $exception);
    }

    public static function invalidChecksum(): self
    {
        return new self('SHA-256 must contain exactly 64 hexadecimal digits.');
    }

    public static function checksumMismatch(): self
    {
        return new self('The downloaded archive does not match the expected SHA-256.');
    }

    public static function phpChecksumRequired(): self
    {
        return new self('Copying PHP translations requires a trusted archive SHA-256 supplied with --sha256.');
    }

    public static function sizeLimitExceeded(int $bytes): self
    {
        return new self("The archive download exceeds the limit of $bytes bytes.");
    }
}

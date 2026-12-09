<?php

declare(strict_types=1);

namespace LaravelLang\Exceptions;

use RuntimeException;

/** @internal Signals that an Eloquent listener cancelled a save. */
final class TranslationSaveRejectedException extends RuntimeException {}

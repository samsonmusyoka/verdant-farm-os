<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** Thrown when metadata-driven validation fails; converted to 422 JSON or a redirect with errors. */
final class ValidationException extends RuntimeException
{
    public function __construct(public readonly array $errors, string $message = 'Validation failed.')
    {
        parent::__construct($message, 422);
    }
}

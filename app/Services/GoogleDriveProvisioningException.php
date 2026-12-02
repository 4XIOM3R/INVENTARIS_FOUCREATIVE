<?php

namespace App\Services;

use RuntimeException;
use Throwable;

class GoogleDriveProvisioningException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        ?Throwable $previous = null,
    ) {
        parent::__construct($errorCode, 0, $previous);
    }
}

<?php

namespace KongoConnect\Sdk\Exceptions;

use Exception;

class KongoFiscalApiException extends Exception
{
    protected int $statusCode;

    public function __construct(string $message, int $statusCode = 500, Exception $previous = null)
    {
        parent::__construct($message, $statusCode, $previous);
        $this->statusCode = $statusCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}

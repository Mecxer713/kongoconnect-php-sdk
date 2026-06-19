<?php

namespace KongoConnect\Sdk\Models;

class FiscalTransactionRequest
{
    public string $transactionId;
    public array $payload;

    public function __construct(string $transactionId, array $payload)
    {
        $this->transactionId = $transactionId;
        $this->payload = $payload;
    }
}

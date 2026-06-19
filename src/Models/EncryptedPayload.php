<?php

namespace KongoConnect\Sdk\Models;

class EncryptedPayload
{
    public string $nonce;
    public string $cipherText;
    public string $tag;
    public string $timestamp;
    public string $requestId;
}

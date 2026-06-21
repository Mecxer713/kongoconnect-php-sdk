<?php

namespace KongoConnect\Sdk\Facades;

use KongoConnect\Sdk\KongoFiscalClient;
use KongoConnect\Sdk\Models\ConnectorConfiguration;
use KongoConnect\Sdk\Models\FiscalTransactionRequest;

class KongoConnect
{
    private static ?KongoFiscalClient $client = null;

    public static function init(?string $licenseKey = null, ?string $deviceToken = null, ?string $baseUrl = null): void
    {
        $config = new ConnectorConfiguration($licenseKey, $deviceToken, $baseUrl);
        self::$client = new KongoFiscalClient($config);
    }

    public static function getClient(): KongoFiscalClient
    {
        if (self::$client === null) {
            throw new \RuntimeException("KongoConnect Facade has not been initialized. Call KongoConnect::init() first.");
        }
        return self::$client;
    }

    public static function sendTransaction(FiscalTransactionRequest $request)
    {
        return self::getClient()->sendTransaction($request);
    }
}

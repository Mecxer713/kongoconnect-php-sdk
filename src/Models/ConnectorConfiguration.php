<?php

namespace KongoConnect\Sdk\Models;

class ConnectorConfiguration
{
    public string $licenseKey;
    public string $deviceToken;
    public string $baseUrl;

    public function __construct(?string $licenseKey = null, ?string $deviceToken = null, ?string $baseUrl = null)
    {
        $this->licenseKey = $licenseKey ?? $_ENV['KONGO_LICENSE_KEY'] ?? getenv('KONGO_LICENSE_KEY');
        $this->deviceToken = $deviceToken ?? $_ENV['KONGO_DEVICE_TOKEN'] ?? getenv('KONGO_DEVICE_TOKEN');
        $this->baseUrl = $baseUrl ?? $_ENV['KONGO_BASE_URL'] ?? getenv('KONGO_BASE_URL');

        if (empty($this->licenseKey) || empty($this->deviceToken) || empty($this->baseUrl)) {
            throw new \InvalidArgumentException("KongoConnect Error: licenseKey, deviceToken and baseUrl are required (or set KONGO_LICENSE_KEY, KONGO_DEVICE_TOKEN and KONGO_BASE_URL in your environment variables).");
        }
    }
}

<?php
require_once __DIR__ . '/src/Models/ConnectorConfiguration.php';
require_once __DIR__ . '/src/Models/FiscalTransactionRequest.php';
require_once __DIR__ . '/src/Security/EncryptionService.php';
require_once __DIR__ . '/src/KongoFiscalClient.php';
require_once __DIR__ . '/src/Exceptions/KongoFiscalApiException.php';
require_once __DIR__ . '/src/Facades/KongoConnect.php';

use KongoConnect\Sdk\Facades\KongoConnect;
use KongoConnect\Sdk\Models\FiscalTransactionRequest;

$LICENSE_KEY = "AGqvh74LGHVmZynvExg6QfjOiEWAtO46el42IKBgzvDjxovlaWAHQx22AUOE";
$DEVICE_TOKEN = "EkqpYTlokzxReRJoC1r3tyhhlCpRVCzG9VG0k5iWMEQjx21vltZToEprH4qT";
$URL = "http://dgi.e-colonneprophetique.org";

KongoConnect::init($LICENSE_KEY, $DEVICE_TOKEN, $URL);

$request = new FiscalTransactionRequest("TEST-PHP-" . time(), [
    "nif" => "A0905435T",
    "rn" => "INV-PHP-" . time() . "-" . rand(1000, 9999),
    "mode" => "TTC",
    "isf" => "1234567890",
    "type" => "FV",
    "items" => [
        [
            "code" => "001",
            "name" => "Test Item",
            "quantity" => 1,
            "price" => 100,
            "taxGroup" => "A"
        ]
    ],
    "client" => [
        "type" => "PM",
        "nif" => "A0905435T",
        "name" => "Entreprise SARL",
        "address" => "123 Avenue des Affaires, Kinshasa",
        "contact" => "+243 81 234 5678"
    ],
    "operator" => [
        "name" => "Admin"
    ]
]);

echo "Sending test transaction via PHP SDK...\n";
try {
    $response = KongoConnect::sendTransaction($request);
    echo "SUCCESS! Response:\n";
    print_r($response);
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

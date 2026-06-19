<?php

namespace KongoConnect\Sdk;

use KongoConnect\Sdk\Models\ConnectorConfiguration;
use KongoConnect\Sdk\Models\FiscalTransactionRequest;
use KongoConnect\Sdk\Models\EncryptedPayload;
use KongoConnect\Sdk\Security\EncryptionService;
use KongoConnect\Sdk\Exceptions\KongoFiscalApiException;
use DateTime;
use DateTimeZone;

class KongoFiscalClient
{
    private ConnectorConfiguration $config;
    private EncryptionService $encryptionService;
    private string $encryptionKey;

    public function __construct(ConnectorConfiguration $config)
    {
        $this->config = $config;
        $this->encryptionService = new EncryptionService();
        
        // Derive or pad key to 32 bytes for AES-256
        $keyBytes = base64_decode($config->licenseKey);
        if ($keyBytes === false || strlen($keyBytes) < 32) {
            $keyBytes = str_pad($config->licenseKey, 32, '0');
        }
        $this->encryptionKey = substr($keyBytes, 0, 32);
    }

    public function sendTransaction(FiscalTransactionRequest $request)
    {
        return $this->executeRequest('api/transactions', $request);
    }

    private function executeRequest(string $endpoint, $requestData)
    {
        $maxRetries = 3;
        $currentTry = 0;

        while (true) {
            try {
                $currentTry++;
                
                // Serialize
                $plainTextJson = json_encode($requestData);

                // Encrypt
                $nonce = null;
                $tag = null;
                $cipherText = $this->encryptionService->encrypt($plainTextJson, $this->encryptionKey, $nonce, $tag);

                $dt = new DateTime('now', new DateTimeZone('UTC'));
                
                $payload = [
                    'nonce' => base64_encode($nonce),
                    'cipherText' => base64_encode($cipherText),
                    'tag' => base64_encode($tag),
                    'timestamp' => $dt->format('Y-m-d\TH:i:s\Z'),
                    'requestId' => $this->encryptionService->generateRequestId()
                ];

                // Execute via cURL
                $url = rtrim($this->config->baseUrl, '/') . '/' . ltrim($endpoint, '/');
                $ch = curl_init($url);
                
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'X-Kongo-License: ' . $this->config->licenseKey
                ]);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($httpCode < 200 || $httpCode >= 300) {
                    throw new KongoFiscalApiException(""API Error: HTTP $httpCode"", $httpCode);
                }

                $encryptedResponse = json_decode($response, true);
                if (!$encryptedResponse || !isset($encryptedResponse['cipherText'])) {
                    throw new KongoFiscalApiException(""Invalid response format"", 500);
                }

                $resNonce = base64_decode($encryptedResponse['nonce']);
                $resCipher = base64_decode($encryptedResponse['cipherText']);
                $resTag = base64_decode($encryptedResponse['tag']);

                $decryptedJson = $this->encryptionService->decrypt($resCipher, $this->encryptionKey, $resNonce, $resTag);
                
                return json_decode($decryptedJson, true);

            } catch (\Exception $ex) {
                if ($currentTry >= $maxRetries) {
                    throw new KongoFiscalApiException(""Failed after $maxRetries attempts: "" . $ex->getMessage(), 500, $ex);
                }
                sleep(pow(2, $currentTry)); // Exponential backoff
            }
        }
    }
}

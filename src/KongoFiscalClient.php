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
        
        $this->encryptionKey = hash('sha256', $config->licenseKey . $config->deviceToken, true);
    }

    public function sendTransaction(FiscalTransactionRequest $request)
    {
        return $this->executeRequest('api/v1/fiscal-transactions', $request);
    }

    private function executeRequest(string $endpoint, $requestData)
    {
        $maxRetries = 3;
        $currentTry = 0;

        while (true) {
            try {
                $currentTry++;
                
                // Serialize
                $dataToSerialize = $requestData;
                if ($requestData instanceof \KongoConnect\Sdk\Models\FiscalTransactionRequest) {
                    $dataToSerialize = $requestData->payload;
                }
                $plainTextJson = json_encode($dataToSerialize);

                // Encrypt
                $nonce = null;
                $tag = null;
                $cipherText = $this->encryptionService->encrypt($plainTextJson, $this->encryptionKey, $nonce, $tag);

                $dt = new DateTime('now', new DateTimeZone('UTC'));
                
                $payload = [
                    'iv' => base64_encode($nonce),
                    'encrypted_payload' => base64_encode($cipherText),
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
                    'X-Api-Key: ' . $this->config->licenseKey,
                    'X-Device-Token: ' . $this->config->deviceToken
                ]);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                $encryptedResponse = json_decode($response, true);
                $decryptedJson = null;

                if ($encryptedResponse && isset($encryptedResponse['encrypted_payload'])) {
                    $resNonce = base64_decode($encryptedResponse['iv']);
                    $resCipher = base64_decode($encryptedResponse['encrypted_payload']);
                    $resTag = base64_decode($encryptedResponse['tag']);

                    try {
                        $decryptedJson = $this->encryptionService->decrypt($resCipher, $this->encryptionKey, $resNonce, $resTag);
                    } catch (\Exception $e) {
                        // Decryption failed
                    }
                }

                if ($httpCode < 200 || $httpCode >= 300) {
                    $errorDetails = $decryptedJson ? $decryptedJson : $response;
                    throw new KongoFiscalApiException("API Error: HTTP $httpCode - " . $errorDetails, $httpCode);
                }

                if (!$decryptedJson) {
                    throw new KongoFiscalApiException("Invalid response format", 500);
                }
                
                return json_decode($decryptedJson, true);

            } catch (\Exception $ex) {
                if ($currentTry >= $maxRetries) {
                    throw new KongoFiscalApiException("Failed after $maxRetries attempts: " . $ex->getMessage(), 500, $ex);
                }
                sleep(pow(2, $currentTry)); // Exponential backoff
            }
        }
    }
}

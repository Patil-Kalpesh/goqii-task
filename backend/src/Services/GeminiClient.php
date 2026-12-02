<?php

namespace App\Services;

use RuntimeException;


class GeminiClient
{
    private string $apiKey;
    private string $model;

    public function __construct(?string $apiKey = null, ?string $model = null)
    {
        $this->apiKey = $apiKey ?? ($_ENV['GEMINI_API_KEY'] ?? '');
        $this->model = $model ?? ($_ENV['GEMINI_MODEL'] ?? 'gemini-flash-latest');
    }

    
    public function generateJson(string $prompt, array $responseSchema): array
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY is not configured');
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent";

        $payload = [
            'contents' => [
                ['parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseSchema' => $responseSchema,
                'temperature' => 0.2,
            ],
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 20,
        ]);

        $raw = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($raw === false) {
            throw new RuntimeException("Gemini request failed: {$curlError}");
        }

        $body = json_decode($raw, true);

        if ($httpCode >= 400) {
            $message = $body['error']['message'] ?? "Gemini API returned HTTP {$httpCode}";
            throw new RuntimeException($message);
        }

        $text = $body['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if ($text === null) {
            throw new RuntimeException('Gemini response had no content — the prompt may have been blocked');
        }

        $decoded = json_decode($text, true);

        if (!is_array($decoded)) {
            throw new RuntimeException('Gemini returned non-JSON content despite structured output mode');
        }

        return $decoded;
    }
}

<?php

namespace App\Services\PepeBot\Clients;

use App\Services\PepeBot\Contracts\LlmClientInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiLlmClient implements LlmClientInterface
{
    public function isConfigured(): bool
    {
        $apiKey = $this->apiKey();
        $model = $this->model();
        $baseUrl = $this->baseUrl();

        return $apiKey !== '' && $model !== '' && $baseUrl !== '';
    }

    /**
     * @param  list<array{role: 'user'|'bot', content: string}>  $history
     */
    public function generate(string $systemPrompt, string $userPrompt, array $history = []): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $model = $this->model();
        $endpoint = sprintf(
            '%s/models/%s:generateContent',
            rtrim($this->baseUrl(), '/'),
            $model,
        );

        $contents = $this->buildContents($history, $userPrompt);

        $generationConfig = [
            'temperature' => 0.3,
            'maxOutputTokens' => 1024,
        ];

        if ($this->supportsThinkingConfig($model)) {
            $generationConfig['thinkingConfig'] = [
                'thinkingBudget' => 0,
            ];
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ],
            'contents' => $contents,
            'generationConfig' => $generationConfig,
        ];

        try {
            $response = Http::timeout($this->timeout())
                ->acceptJson()
                ->asJson()
                ->withHeaders([
                    'x-goog-api-key' => $this->apiKey(),
                ])
                ->post($endpoint, $payload);

            if ($response->failed()) {
                $errorStatus = $response->json('error.status');
                $errorMessage = $response->json('error.message');
                $rawMessage = is_string($errorMessage) && trim($errorMessage) !== ''
                    ? $errorMessage
                    : $response->body();

                Log::warning('Gemini API HTTP request failed.', [
                    'provider' => 'gemini',
                    'model' => $model,
                    'status' => $response->status(),
                    'error_status' => is_string($errorStatus) ? $this->sanitizeLogText($errorStatus, 80) : null,
                    'error_message' => $this->sanitizeLogText($rawMessage),
                ]);

                return null;
            }

            $candidates = $response->json('candidates');
            $finishReason = $response->json('candidates.0.finishReason');
            $blockReason = $response->json('promptFeedback.blockReason');
            $parts = $response->json('candidates.0.content.parts');

            if (! is_array($parts)) {
                Log::warning('Gemini API response did not contain candidate parts.', [
                    'provider' => 'gemini',
                    'model' => $model,
                    'status' => $response->status(),
                    'candidates_count' => is_array($candidates) ? count($candidates) : 0,
                    'finish_reason' => is_string($finishReason) ? $this->sanitizeLogText($finishReason, 80) : null,
                    'block_reason' => is_string($blockReason) ? $this->sanitizeLogText($blockReason, 80) : null,
                ]);

                return null;
            }

            $textSegments = [];

            foreach ($parts as $part) {
                if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                    $trimmedPart = trim($part['text']);
                    if ($trimmedPart !== '') {
                        $textSegments[] = $trimmedPart;
                    }
                }
            }

            if ($textSegments === []) {
                Log::warning('Gemini API response contained parts without text.', [
                    'provider' => 'gemini',
                    'model' => $model,
                    'status' => $response->status(),
                    'parts_count' => count($parts),
                    'finish_reason' => is_string($finishReason) ? $this->sanitizeLogText($finishReason, 80) : null,
                    'block_reason' => is_string($blockReason) ? $this->sanitizeLogText($blockReason, 80) : null,
                ]);

                return null;
            }

            return implode("\n\n", $textSegments);
        } catch (Throwable $exception) {
            Log::warning('Gemini API request threw an exception.', [
                'provider' => 'gemini',
                'model' => $model,
                'timeout' => $this->timeout(),
                'exception' => $exception::class,
                'message' => $this->sanitizeLogText($exception->getMessage()),
            ]);

            return null;
        }
    }

    /**
     * Susun dan normalisasi riwayat percakapan agar memenuhi aturan peran bergantian Gemini.
     *
     * @param  list<array{role: 'user'|'bot', content: string}>  $history
     * @return list<array{role: 'user'|'model', parts: list<array{text: string}>}>
     */
    protected function buildContents(array $history, string $userPrompt): array
    {
        $rawTurns = [];

        foreach ($history as $item) {
            if (trim($item['content']) === '') {
                continue;
            }

            $rawTurns[] = [
                'role' => $item['role'] === 'bot' ? 'model' : 'user',
                'text' => $item['content'],
            ];
        }

        $rawTurns[] = [
            'role' => 'user',
            'text' => $userPrompt,
        ];

        $normalized = [];

        foreach ($rawTurns as $turn) {
            if ($normalized === [] && $turn['role'] === 'model') {
                continue;
            }

            $lastIndex = count($normalized) - 1;

            if ($lastIndex >= 0 && $normalized[$lastIndex]['role'] === $turn['role']) {
                $normalized[$lastIndex]['parts'][] = ['text' => $turn['text']];

                continue;
            }

            $normalized[] = [
                'role' => $turn['role'],
                'parts' => [
                    ['text' => $turn['text']],
                ],
            ];
        }

        return $normalized;
    }

    protected function supportsThinkingConfig(string $model): bool
    {
        return str_starts_with(strtolower($model), 'gemini-2.5');
    }

    protected function sanitizeLogText(?string $value, int $maxLength = 300): ?string
    {
        if ($value === null) {
            return null;
        }

        $sanitized = trim($value);

        if ($sanitized === '') {
            return null;
        }

        $apiKey = $this->apiKey();

        if ($apiKey !== '') {
            $sanitized = str_replace($apiKey, '[REDACTED]', $sanitized);
        }

        $sanitized = (string) preg_replace('/AIza[0-9A-Za-z_-]+/', '[REDACTED]', $sanitized);
        $sanitized = (string) preg_replace('/([?&](?:key|api_key|token)=)[^&\s]+/i', '$1[REDACTED]', $sanitized);
        $sanitized = (string) preg_replace('/(Bearer\s+)[A-Za-z0-9._-]+/i', '$1[REDACTED]', $sanitized);
        $sanitized = (string) preg_replace('/\s+/', ' ', strip_tags($sanitized));
        $sanitized = trim($sanitized);

        if ($sanitized === '') {
            return null;
        }

        if (mb_strlen($sanitized) > $maxLength) {
            return mb_substr($sanitized, 0, $maxLength).'...';
        }

        return $sanitized;
    }

    protected function apiKey(): string
    {
        $value = config('pepebot.providers.gemini.api_key');

        return is_string($value) ? trim($value) : '';
    }

    protected function model(): string
    {
        $value = config('pepebot.providers.gemini.model', 'gemini-2.5-flash');

        return is_string($value) ? trim($value) : '';
    }

    protected function baseUrl(): string
    {
        $value = config(
            'pepebot.providers.gemini.base_url',
            'https://generativelanguage.googleapis.com/v1beta',
        );

        return is_string($value) ? trim($value) : '';
    }

    protected function timeout(): int
    {
        $value = config('pepebot.providers.gemini.timeout', config('pepebot.timeout', 15));

        return is_numeric($value) && (int) $value > 0 ? (int) $value : 15;
    }
}

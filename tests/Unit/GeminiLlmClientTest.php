<?php

namespace Tests\Unit;

use App\Services\PepeBot\Clients\GeminiLlmClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class GeminiLlmClientTest extends TestCase
{
    public function test_generate_sends_normalized_history_and_token_config_and_returns_text(): void
    {
        config([
            'pepebot.providers.gemini.api_key' => 'fake-secret-key-123',
            'pepebot.providers.gemini.model' => 'gemini-2.5-flash',
            'pepebot.providers.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'pepebot.providers.gemini.timeout' => 15,
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'finishReason' => 'STOP',
                        'content' => [
                            'parts' => [
                                ['text' => 'Paragraf pertama jawaban.'],
                                ['text' => 'Paragraf kedua jawaban.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $client = new GeminiLlmClient;

        $result = $client->generate(
            'Instruksi sistem portal desa',
            'Pertanyaan terbaru warga',
            [
                ['role' => 'bot', 'content' => 'Halo pembuka dari bot (harus dilewati di awal)'],
                ['role' => 'user', 'content' => 'Pertanyaan awal 1'],
                ['role' => 'user', 'content' => '   '],
                ['role' => 'user', 'content' => 'Pertanyaan awal 2'],
                ['role' => 'bot', 'content' => 'Jawaban bot 1'],
                ['role' => 'bot', 'content' => 'Jawaban bot 2'],
                ['role' => 'user', 'content' => 'Pertanyaan lanjutan sebelumnya'],
            ],
        );

        $this->assertSame("Paragraf pertama jawaban.\n\nParagraf kedua jawaban.", $result);

        Http::assertSent(function (HttpClientRequest $request): bool {
            $data = $request->data();
            $contents = $data['contents'] ?? [];
            $generationConfig = $data['generationConfig'] ?? [];

            return $request->hasHeader('x-goog-api-key', 'fake-secret-key-123')
                && ($generationConfig['maxOutputTokens'] ?? null) === 1024
                && ($generationConfig['thinkingConfig']['thinkingBudget'] ?? null) === 0
                && count($contents) === 3
                && $contents[0]['role'] === 'user'
                && $contents[0]['parts'] === [
                    ['text' => 'Pertanyaan awal 1'],
                    ['text' => 'Pertanyaan awal 2'],
                ]
                && $contents[1]['role'] === 'model'
                && $contents[1]['parts'] === [
                    ['text' => 'Jawaban bot 1'],
                    ['text' => 'Jawaban bot 2'],
                ]
                && $contents[2]['role'] === 'user'
                && $contents[2]['parts'] === [
                    ['text' => 'Pertanyaan lanjutan sebelumnya'],
                    ['text' => 'Pertanyaan terbaru warga'],
                ];
        });
    }

    public function test_generate_logs_sanitized_http_error_and_returns_null(): void
    {
        config([
            'pepebot.providers.gemini.api_key' => 'fake-secret-key-123',
            'pepebot.providers.gemini.model' => 'gemini-2.5-flash',
            'pepebot.providers.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        Log::spy();
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => [
                    'status' => 'INVALID_ARGUMENT',
                    'message' => 'API key not valid for fake-secret-key-123 and AIzaSyFakeKeyPattern999',
                ],
            ], 400),
        ]);

        $client = new GeminiLlmClient;
        $result = $client->generate('Rahasia sistem prompt', 'Rahasia pertanyaan pengguna');

        $this->assertNull($result);

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $serialized = json_encode($context) ?: '';

                return $message === 'Gemini API HTTP request failed.'
                    && ($context['status'] ?? null) === 400
                    && ($context['error_status'] ?? null) === 'INVALID_ARGUMENT'
                    && str_contains((string) ($context['error_message'] ?? ''), '[REDACTED]')
                    && ! str_contains($serialized, 'fake-secret-key-123')
                    && ! str_contains($serialized, 'AIzaSyFakeKeyPattern999')
                    && ! str_contains($serialized, 'Rahasia sistem prompt')
                    && ! str_contains($serialized, 'Rahasia pertanyaan pengguna');
            });
    }

    public function test_generate_logs_finish_and_block_reason_when_parts_are_missing(): void
    {
        config([
            'pepebot.providers.gemini.api_key' => 'fake-secret-key-123',
            'pepebot.providers.gemini.model' => 'gemini-2.5-flash',
            'pepebot.providers.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        Log::spy();
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'finishReason' => 'MAX_TOKENS',
                    ],
                ],
                'promptFeedback' => [
                    'blockReason' => 'OTHER',
                ],
            ], 200),
        ]);

        $client = new GeminiLlmClient;

        $this->assertNull($client->generate('Rahasia sistem prompt', 'Pertanyaan pertama'));

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $serialized = json_encode($context) ?: '';

                return $message === 'Gemini API response did not contain candidate parts.'
                    && ($context['finish_reason'] ?? null) === 'MAX_TOKENS'
                    && ($context['block_reason'] ?? null) === 'OTHER'
                    && ! str_contains($serialized, 'Pertanyaan pertama')
                    && ! str_contains($serialized, 'fake-secret-key-123');
            });
    }

    public function test_generate_logs_finish_and_block_reason_when_parts_have_no_text(): void
    {
        config([
            'pepebot.providers.gemini.api_key' => 'fake-secret-key-123',
            'pepebot.providers.gemini.model' => 'gemini-2.5-flash',
            'pepebot.providers.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        Log::spy();
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'finishReason' => 'SAFETY',
                        'content' => [
                            'parts' => [
                                ['thought' => true, 'text' => '   '],
                            ],
                        ],
                    ],
                ],
                'promptFeedback' => [
                    'blockReason' => 'SAFETY',
                ],
            ], 200),
        ]);

        $client = new GeminiLlmClient;

        $this->assertNull($client->generate('Rahasia sistem prompt', 'Pertanyaan kedua'));

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $serialized = json_encode($context) ?: '';

                return $message === 'Gemini API response contained parts without text.'
                    && ($context['finish_reason'] ?? null) === 'SAFETY'
                    && ($context['block_reason'] ?? null) === 'SAFETY'
                    && ! str_contains($serialized, 'Pertanyaan kedua')
                    && ! str_contains($serialized, 'fake-secret-key-123');
            });
    }

    public function test_generate_logs_sanitized_exception_and_returns_null(): void
    {
        config([
            'pepebot.providers.gemini.api_key' => 'fake-secret-key-123',
            'pepebot.providers.gemini.model' => 'gemini-2.5-flash',
            'pepebot.providers.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        Log::spy();
        Http::preventStrayRequests();
        Http::fake([
            'generativelanguage.googleapis.com/*' => function (): never {
                throw new ConnectionException(
                    'cURL error 28 while calling https://generativelanguage.googleapis.com/v1beta?key=fake-secret-key-123',
                );
            },
        ]);

        $client = new GeminiLlmClient;
        $result = $client->generate('Rahasia sistem prompt', 'Pertanyaan sensitif warga');

        $this->assertNull($result);

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $serialized = json_encode($context) ?: '';

                return $message === 'Gemini API request threw an exception.'
                    && ($context['exception'] ?? null) === ConnectionException::class
                    && str_contains((string) ($context['message'] ?? ''), '[REDACTED]')
                    && ! str_contains($serialized, 'fake-secret-key-123')
                    && ! str_contains($serialized, 'Pertanyaan sensitif warga')
                    && ! str_contains($serialized, 'Rahasia sistem prompt');
            });
    }
}

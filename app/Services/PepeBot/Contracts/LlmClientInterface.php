<?php

namespace App\Services\PepeBot\Contracts;

interface LlmClientInterface
{
    /**
     * Determine whether the underlying AI provider has valid configuration
     * (such as a non-empty API key and model name) to accept requests.
     */
    public function isConfigured(): bool;

    /**
     * Generate a grounded reply using the configured AI provider.
     *
     * Returns null when AI generation is unavailable, unconfigured, or fails
     * so PepeBotService can safely fall back to local retrieval/fallback.
     *
     * @param  list<array{role: 'user'|'bot', content: string}>  $history
     */
    public function generate(string $systemPrompt, string $userPrompt, array $history = []): ?string;
}

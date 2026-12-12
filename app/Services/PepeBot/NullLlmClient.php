<?php

namespace App\Services\PepeBot;

use App\Services\PepeBot\Contracts\LlmClientInterface;

/**
 * Implementasi default LlmClientInterface ketika AI belum diaktifkan
 * atau belum ada adapter provider eksternal yang dipasang.
 */
class NullLlmClient implements LlmClientInterface
{
    public function isConfigured(): bool
    {
        return false;
    }

    /**
     * @param  list<array{role: 'user'|'bot', content: string}>  $history
     */
    public function generate(string $systemPrompt, string $userPrompt, array $history = []): ?string
    {
        return null;
    }
}

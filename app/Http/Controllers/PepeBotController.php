<?php

namespace App\Http\Controllers;

use App\Http\Requests\PepeBotRequest;
use App\Services\PepeBot\PepeBotService;
use Illuminate\Http\JsonResponse;

class PepeBotController extends Controller
{
    public function __construct(public PepeBotService $pepeBotService) {}

    /**
     * Handle an incoming PepeBot question using grounded portal knowledge.
     */
    public function ask(PepeBotRequest $request): JsonResponse
    {
        /** @var string $message */
        $message = $request->validated('message');

        /** @var list<array{role: 'user'|'bot', content: string}> $history */
        $history = $request->validated('history') ?? [];

        return response()->json(
            $this->pepeBotService->reply($message, $history),
        );
    }
}

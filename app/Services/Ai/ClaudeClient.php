<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Thin wrapper over the Anthropic Messages API using Laravel's HTTP client.
 */
class ClaudeClient
{
    public function configured(): bool
    {
        return filled(config('anthropic.api_key'));
    }

    /**
     * Send a Messages API request.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<int, array<string, mixed>>|null  $tools
     * @param  array<string, mixed>|null  $toolChoice
     * @return array{text: string, tool_input: array<string, mixed>|null, input_tokens: int, output_tokens: int, model: string}
     */
    public function message(string $system, array $messages, ?array $tools = null, ?array $toolChoice = null): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('Anthropic API key is not configured.');
        }

        $payload = [
            'model' => config('anthropic.model'),
            'max_tokens' => config('anthropic.max_tokens'),
            'system' => $system,
            'messages' => $messages,
        ];

        if ($tools) {
            $payload['tools'] = $tools;
        }
        if ($toolChoice) {
            $payload['tool_choice'] = $toolChoice;
        }

        $response = $this->request($payload);

        if ($response->failed()) {
            Log::warning('Anthropic API error', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            // Surface the API's own explanation (e.g. low credit balance,
            // invalid model) instead of a bare status code.
            $apiMessage = $response->json('error.message');

            throw new RuntimeException(
                $apiMessage
                    ? 'Anthropic API (HTTP '.$response->status().'): '.$apiMessage
                    : 'Anthropic API error: HTTP '.$response->status()
            );
        }

        return $this->parse($response);
    }

    protected function request(array $payload): Response
    {
        $retries = (int) config('anthropic.retries', 3);
        $base = (int) config('anthropic.retry_base_ms', 800);

        return Http::withHeaders([
            'x-api-key' => config('anthropic.api_key'),
            'anthropic-version' => config('anthropic.version'),
            'content-type' => 'application/json',
        ])
            ->timeout((int) config('anthropic.timeout', 60))
            ->retry($retries, $base, function ($exception, $request) {
                // Retry on connection errors and 429 / 5xx responses.
                $response = $exception instanceof RequestException
                    ? $exception->response
                    : null;

                if ($response === null) {
                    return true;
                }

                return $response->status() === 429 || $response->status() >= 500;
            }, throw: false)
            ->post(rtrim((string) config('anthropic.base_url'), '/').'/v1/messages', $payload);
    }

    /**
     * @return array{text: string, tool_input: array<string, mixed>|null, input_tokens: int, output_tokens: int, model: string}
     */
    protected function parse(Response $response): array
    {
        $data = $response->json();

        $text = '';
        $toolInput = null;

        foreach ($data['content'] ?? [] as $block) {
            if (($block['type'] ?? null) === 'text') {
                $text .= $block['text'];
            } elseif (($block['type'] ?? null) === 'tool_use') {
                $toolInput = $block['input'] ?? [];
            }
        }

        return [
            'text' => trim($text),
            'tool_input' => $toolInput,
            'input_tokens' => (int) ($data['usage']['input_tokens'] ?? 0),
            'output_tokens' => (int) ($data['usage']['output_tokens'] ?? 0),
            'model' => $data['model'] ?? config('anthropic.model'),
        ];
    }
}

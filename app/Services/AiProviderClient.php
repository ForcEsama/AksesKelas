<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class AiProviderClient
{
    public function isConfigured(): bool
    {
        return (bool) config('inclusive_studio.ai.enabled')
            && filled(config('inclusive_studio.ai.endpoint'))
            && filled(config('inclusive_studio.ai.api_key'))
            && filled(config('inclusive_studio.ai.model'));
    }

    /**
     * Send only feature-constructed messages to the configured compatible endpoint.
     * Provider errors are normalized so credentials and upstream bodies never reach clients.
     */
    public function complete(array $messages, float $temperature = 0.2): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('AI provider is unavailable.');
        }

        $endpoint = (string) config('inclusive_studio.ai.endpoint');
        $parts = parse_url($endpoint);
        $allowed = is_array($parts)
            && (($parts['scheme'] ?? null) === 'https'
                || (($parts['scheme'] ?? null) === 'http' && in_array($parts['host'] ?? null, ['127.0.0.1', 'localhost', '::1'], true)));
        if (! $allowed) {
            throw new RuntimeException('AI provider endpoint is not allowed.');
        }

        try {
            $response = Http::withToken((string) config('inclusive_studio.ai.api_key'))
                ->acceptJson()
                ->timeout((int) config('inclusive_studio.ai.timeout'))
                ->post($endpoint, [
                    'model' => config('inclusive_studio.ai.model'),
                    'messages' => $messages,
                    'temperature' => $temperature,
                ]);
        } catch (Throwable $exception) {
            throw new RuntimeException('AI provider request failed.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('AI provider is unavailable.');
        }

        $content = trim((string) data_get($response->json(), 'choices.0.message.content'));
        if ($content === '') {
            throw new RuntimeException('AI provider returned an empty response.');
        }

        return $content;
    }
}

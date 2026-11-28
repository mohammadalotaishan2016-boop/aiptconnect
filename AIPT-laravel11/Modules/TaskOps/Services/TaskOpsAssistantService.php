<?php

namespace Modules\TaskOps\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\TaskOps\Support\TaskOpsAssistantKnowledge;

/**
 * TaskOps assistant — DeepSeek API only. Set DEEPSEEK_API_KEY (see config/services.php, key deepseek).
 */
class TaskOpsAssistantService
{
    public function isConfigured(): bool
    {
        $key = config('services.deepseek.api_key');

        return is_string($key) && $key !== '';
    }

    public function isEnabled(): bool
    {
        return (bool) config('taskops.assistant.enabled', true) && $this->isConfigured();
    }

    /**
     * @return array{api_key: string, base_url: string}|null
     */
    protected function resolveDeepSeekCredentials(): ?array
    {
        $key = config('services.deepseek.api_key');
        if (! is_string($key) || $key === '') {
            return null;
        }

        $base = trim((string) config('services.deepseek.base_url', 'https://api.deepseek.com/v1'));
        $base = rtrim($base, '/');
        if (! str_contains($base, '/v1')) {
            $base .= '/v1';
        }

        return [
            'api_key' => $key,
            'base_url' => $base,
        ];
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{ok: bool, reply?: string, error?: string}
     */
    public function chat(string $userMessage, array $history = []): array
    {
        $creds = $this->resolveDeepSeekCredentials();
        if (! $this->isEnabled() || $creds === null) {
            return ['ok' => false, 'error' => 'Set DEEPSEEK_API_KEY in .env and run php artisan config:clear.'];
        }

        $maxTokens = (int) config('taskops.assistant.max_tokens', 1600);
        $temperature = (float) config('taskops.assistant.temperature', 0.35);
        $maxTurns = (int) config('taskops.assistant.max_history_turns', 8);
        $model = (string) config('taskops.assistant.model', 'deepseek-chat');

        $appUrl = rtrim((string) config('app.url'), '/');
        $system = TaskOpsAssistantKnowledge::systemPrompt($appUrl);

        $messages = [
            ['role' => 'system', 'content' => $system],
        ];

        $trimmedHistory = array_slice($history, -($maxTurns * 2));
        foreach ($trimmedHistory as $row) {
            if (! is_array($row)) {
                continue;
            }
            $role = $row['role'] ?? '';
            $content = isset($row['content']) ? trim((string) $row['content']) : '';
            if (! in_array($role, ['user', 'assistant'], true) || $content === '') {
                continue;
            }
            if (strlen($content) > 12000) {
                $content = substr($content, 0, 12000).'…';
            }
            $messages[] = ['role' => $role, 'content' => $content];
        }

        $messages[] = ['role' => 'user', 'content' => $userMessage];

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => min($maxTokens, 8192),
            'temperature' => $temperature,
            'stream' => false,
        ];

        $response = $this->postChatCompletion($creds, $payload);

        if ($response === null) {
            return ['ok' => false, 'error' => 'Could not reach the DeepSeek API.'];
        }

        if (! $response->successful()) {
            $detail = $this->formatProviderError($response);
            Log::warning('TaskOps Assistant API error', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 2000),
            ]);

            return ['ok' => false, 'error' => $detail];
        }

        $json = $response->json();
        $text = $json['choices'][0]['message']['content'] ?? null;
        if (! is_string($text) || $text === '') {
            $reasoning = $json['choices'][0]['message']['reasoning_content'] ?? null;
            if (is_string($reasoning) && $reasoning !== '') {
                return ['ok' => true, 'reply' => $reasoning];
            }

            return ['ok' => false, 'error' => 'Empty response from DeepSeek.'];
        }

        return ['ok' => true, 'reply' => $text];
    }

    /**
     * @param  array{api_key: string, base_url: string}  $creds
     * @param  array{model: string, messages: array, max_tokens: int, temperature: float, stream: bool}  $payload
     */
    protected function postChatCompletion(array $creds, array $payload): ?Response
    {
        $chatUrl = $creds['base_url'].'/chat/completions';

        try {
            return Http::withHeaders([
                'Authorization' => 'Bearer '.$creds['api_key'],
                'Content-Type' => 'application/json',
            ])
                ->acceptJson()
                ->asJson()
                ->timeout(120)
                ->connectTimeout(15)
                ->post($chatUrl, $payload);
        } catch (\Throwable $e) {
            Log::warning('TaskOps Assistant HTTP failure', ['e' => $e->getMessage(), 'url' => $chatUrl]);

            return null;
        }
    }

    protected function formatProviderError(Response $response): string
    {
        $json = $response->json();
        $msg = null;
        if (is_array($json)) {
            $msg = $json['error']['message'] ?? $json['error']['code'] ?? $json['message'] ?? null;
        }

        $status = $response->status();
        $lower = is_string($msg) ? strtolower($msg) : '';

        $isBalance = $status === 402
            || (str_contains($lower, 'insufficient') && str_contains($lower, 'balance'));

        if ($isBalance) {
            return 'DeepSeek: insufficient balance. Add credits at https://platform.deepseek.com';
        }

        if (is_string($msg) && $msg !== '') {
            return Str::limit($msg, 600);
        }

        $hint = match ($status) {
            401 => 'Invalid DEEPSEEK_API_KEY — create a key at https://platform.deepseek.com/api_keys',
            429 => 'Rate limit — wait and try again.',
            default => 'Check DEEPSEEK_API_KEY, TASKOPS_ASSISTANT_MODEL, and DEEPSEEK_BASE_URL.',
        };

        return 'HTTP '.$status.'. '.$hint;
    }
}

<?php
declare(strict_types=1);

namespace App\Services;

/**
 * One call into whichever language model the admin picked at /admin/settings
 * (Anthropic Claude, OpenAI or Google Gemini). Server side only; the key never reaches a browser.
 */
final class AI
{
    /** @return array{ok:bool, text:?string, error:?string} */
    public static function complete(string $system, string $prompt, int $maxTokens = 800): array
    {
        $provider = (string) Settings::get('ai_provider', 'anthropic');
        $key = (string) Settings::get('ai_api_key', '');
        $model = trim((string) Settings::get('ai_model'));
        if ($key === '' || $model === '') {
            return ['ok' => false, 'text' => null, 'error' => 'No AI provider is set up yet (admin, Integrations).'];
        }
        switch ($provider) {
            case 'openai':
                [$code, $body] = Http::postJson('https://api.openai.com/v1/chat/completions', [
                    'model' => $model, 'max_completion_tokens' => $maxTokens,
                    'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]],
                ], ['Authorization: Bearer ' . $key], 60);
                $data = json_decode($body, true);
                $text = $data['choices'][0]['message']['content'] ?? null;
                $err = $data['error']['message'] ?? null;
                break;
            case 'gemini':
                [$code, $body] = Http::postJson('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent', [
                    'systemInstruction' => ['parts' => [['text' => $system]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['maxOutputTokens' => $maxTokens],
                ], ['x-goog-api-key: ' . $key], 60);
                $data = json_decode($body, true);
                $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
                $err = $data['error']['message'] ?? null;
                break;
            default:
                [$code, $body] = Http::postJson('https://api.anthropic.com/v1/messages', [
                    'model' => $model, 'max_tokens' => $maxTokens, 'system' => $system,
                    'messages' => [['role' => 'user', 'content' => $prompt]],
                ], ['x-api-key: ' . $key, 'anthropic-version: 2023-06-01'], 60);
                $data = json_decode($body, true);
                $text = null;
                foreach ($data['content'] ?? [] as $block) {
                    if (($block['type'] ?? '') === 'text') {
                        $text = ($text ?? '') . $block['text'];
                    }
                }
                $err = $data['error']['message'] ?? null;
        }
        if ($code === 200 && is_string($text) && $text !== '') {
            return ['ok' => true, 'text' => $text, 'error' => null];
        }
        return ['ok' => false, 'text' => null, 'error' => $err ?: ($code === 0 ? 'Could not reach the provider: ' . mb_substr($body, 0, 120) : "HTTP {$code}")];
    }
}

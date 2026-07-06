<?php

declare(strict_types=1);

namespace App\Services\AI\Drivers;

use App\Services\AI\Contracts\AiDriver;
use Illuminate\Support\Facades\Http;

/**
 * فاز ۱۴ — تحلیل احساس با Claude (اختیاری).
 * طراحی مقاوم: هر خطا/timeout ⇒ null ⇒ SentimentAnalyzer به rule engine برمی‌گردد.
 * (سازگار با محدودیت‌های دسترسی بین‌الملل — سیستم بدون این سرویس کامل کار می‌کند)
 */
class AnthropicDriver implements AiDriver
{
    public function analyzeSentiment(string $text, string $locale): ?array
    {
        $cfg = config('ai.anthropic');
        if (empty($cfg['api_key'])) {
            return null;
        }

        try {
            $response = Http::timeout((int) config('ai.timeout_seconds', 12))
                ->withHeaders([
                    'x-api-key' => $cfg['api_key'],
                    'anthropic-version' => '2023-06-01',
                ])
                ->post($cfg['base_url'] . '/messages', [
                    'model' => $cfg['model'],
                    'max_tokens' => 200,
                    'messages' => [[
                        'role' => 'user',
                        'content' => "Patient feedback (locale {$locale}). Respond ONLY with JSON: "
                            . '{"sentiment":"positive|neutral|negative","score":0..1,"summary":"one line"}'
                            . "\n\nFeedback: " . mb_substr($text, 0, 1500),
                    ]],
                ]);

            if ($response->failed()) {
                return null;
            }

            $raw = data_get($response->json(), 'content.0.text', '');
            $json = json_decode(trim(str_replace(['```json', '```'], '', $raw)), true);

            return is_array($json) && isset($json['sentiment']) ? $json : null;
        } catch (\Throwable) {
            return null;
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AiAnalysis;
use App\Models\SurveyResponse;

/**
 * تحلیل احساس بازخورد — طراحی fallback-first:
 * هسته با Rule Engine داخلی کار می‌کند (بدون وابستگی به AI خارجی)؛
 * اگر AI_DRIVER تنظیم شده باشد، نتیجه دقیق‌تر جایگزین می‌شود.
 */
class SentimentAnalyzer
{
    private const NEGATIVE_HINTS = [
        // fa
        'بد', 'ضعیف', 'ناراضی', 'درد', 'شکایت', 'افتضاح', 'طولانی', 'بی‌احترامی', 'گران',
        // en
        'bad', 'poor', 'terrible', 'complaint', 'rude', 'expensive', 'disappointed',
        // tr
        'kötü', 'şikayet', 'pahalı',
        // ar
        'سيء', 'شكوى', 'غالي',
    ];

    public function __construct(private \App\Services\AI\Contracts\AiDriver $ai) {}

    /** @return array{sentiment: string, score: float} */
    public function analyze(SurveyResponse $response): array
    {
        // فاز ۱۴: اول AI (اگر فعال و در دسترس) — هر خطا ⇒ fallback به rule engine
        $provider = 'rule_engine';
        $result = null;

        if ($response->feedback_text) {
            $aiResult = $this->ai->analyzeSentiment($response->feedback_text, $response->locale ?? 'fa');
            if ($aiResult !== null) {
                $result = ['sentiment' => $aiResult['sentiment'], 'score' => (float) $aiResult['score']];
                $provider = config('ai.driver');
            }
        }

        $result ??= $this->ruleBased($response);

        AiAnalysis::create([
            'tenant_id' => $response->tenant_id,
            'subject_type' => SurveyResponse::class,
            'subject_id' => $response->id,
            'analysis_type' => 'sentiment',
            'provider' => $provider,
            'result_json' => $result,
        ]);

        return $result;
    }

    private function ruleBased(SurveyResponse $r): array
    {
        // امتیاز عددی وزن اصلی را دارد
        if ($r->rating !== null) {
            if ($r->rating >= 4) {
                return ['sentiment' => 'positive', 'score' => $r->rating / 5];
            }
            if ($r->rating <= 2) {
                return ['sentiment' => 'negative', 'score' => $r->rating / 5];
            }
        }

        $text = mb_strtolower((string) $r->feedback_text);
        foreach (self::NEGATIVE_HINTS as $hint) {
            if ($text !== '' && str_contains($text, $hint)) {
                return ['sentiment' => 'negative', 'score' => 0.3];
            }
        }

        return ['sentiment' => $r->rating === 3 ? 'neutral' : 'positive', 'score' => 0.6];
    }
}

<?php

declare(strict_types=1);

namespace App\Services\AI\Contracts;

interface AiDriver
{
    /** @return array{sentiment: string, score: float, summary?: string}|null null یعنی در دسترس نیست → fallback */
    public function analyzeSentiment(string $text, string $locale): ?array;
}

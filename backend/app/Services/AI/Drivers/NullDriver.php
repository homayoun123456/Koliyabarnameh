<?php

declare(strict_types=1);

namespace App\Services\AI\Drivers;

use App\Services\AI\Contracts\AiDriver;

class NullDriver implements AiDriver
{
    public function analyzeSentiment(string $text, string $locale): ?array
    {
        return null; // همیشه fallback به rule engine
    }
}

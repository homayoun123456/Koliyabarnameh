<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Models\Contact;
use App\Models\MessageTemplate;

/**
 * رندر قالب پیام چندزبانه.
 * زنجیره انتخاب زبان: زبان بیمار → زبان پیش‌فرض tenant → fa
 * زنجیره انتخاب قالب: قالب اختصاصی tenant → قالب سراسری (tenant_id = null)
 * Placeholderها: {name}, {volume_ml}, {target_ml}, {slot_time}, {doctor}, {code}, ...
 */
class TemplateRenderer
{
    /** @return array{subject: ?string, body: string, locale: string} */
    public function render(string $templateKey, string $channel, Contact $contact, array $vars = []): array
    {
        $locales = array_unique(array_filter([
            $contact->locale,
            $contact->tenant?->default_locale,
            ...config('messaging.locale_fallback_chain', ['fa']),
        ]));

        $template = null;
        $usedLocale = 'fa';

        foreach ($locales as $locale) {
            $template = MessageTemplate::withoutGlobalScopes()
                ->where('key', $templateKey)
                ->where('channel', $channel)
                ->where('locale', $locale)
                ->where('is_active', true)
                ->where(fn ($q) => $q->where('tenant_id', $contact->tenant_id)->orWhereNull('tenant_id'))
                ->orderByRaw('tenant_id NULLS LAST') // اولویت با قالب اختصاصی tenant
                ->first();

            if ($template) {
                $usedLocale = $locale;
                break;
            }
        }

        if (! $template) {
            throw new \DomainException("template_not_found: {$templateKey}/{$channel}");
        }

        $vars = ['name' => trim($contact->first_name . ' ' . $contact->last_name), ...$vars];

        return [
            'subject' => $template->subject ? $this->interpolate($template->subject, $vars) : null,
            'body' => $this->interpolate($template->body, $vars),
            'locale' => $usedLocale,
        ];
    }

    private function interpolate(string $text, array $vars): string
    {
        return preg_replace_callback(
            '/\{(\w+)\}/',
            fn ($m) => (string) ($vars[$m[1]] ?? $m[0]),
            $text,
        );
    }
}

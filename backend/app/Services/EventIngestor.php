<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Contact;
use App\Models\ContactIdentity;
use App\Models\Event;
use App\Jobs\ProcessDomainEventJob;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * نقطه ورود واحد همه رویدادها به سیستم (فاز ۴).
 *
 * منابع: POST /api/v1/events | webhook ووکامرس | فرم وردپرس | ثبت دستی منشی | اپ
 * تضمین‌ها:
 *  - Idempotency با idempotency_key (رویداد تکراری نادیده گرفته می‌شود)
 *  - Upsert مخاطب بر اساس identity خارجی یا شماره موبایل
 *  - بعد از ثبت، پردازش دامنه (پاداش، journey، ...) به صف می‌رود
 */
class EventIngestor
{
    /**
     * @param array{
     *   name: string,
     *   occurred_at?: string,
     *   idempotency_key?: string,
     *   source?: string,
     *   payload?: array,
     *   contact?: array{phone?: string, email?: string, first_name?: string, last_name?: string,
     *                   locale?: string, country_code?: string, city?: string,
     *                   provider?: string, external_id?: string, referral_code?: string}
     * } $data
     */
    public function ingest(int $tenantId, array $data): ?Event
    {
        return DB::transaction(function () use ($tenantId, $data): ?Event {
            // Idempotency
            $idemKey = $data['idempotency_key'] ?? null;
            if ($idemKey && Event::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('idempotency_key', $idemKey)
                ->exists()) {
                return null; // duplicate — قبلاً پردازش شده
            }

            $contact = isset($data['contact'])
                ? $this->upsertContact($tenantId, $data['contact'])
                : null;

            $event = Event::create([
                'tenant_id' => $tenantId,
                'contact_id' => $contact?->id,
                'name' => $data['name'],
                'payload' => $data['payload'] ?? null,
                'source' => $data['source'] ?? 'api',
                'idempotency_key' => $idemKey,
                'occurred_at' => isset($data['occurred_at']) ? now()->parse($data['occurred_at']) : now(),
            ]);

            // اگر کد معرف همراه بود (نصب/ثبت‌نام از لینک دعوت) → attribution
            if ($contact && ! empty($data['contact']['referral_code'])) {
                app(ReferralAttributor::class)->attribute($contact, (string) $data['contact']['referral_code']);
            }

            ProcessDomainEventJob::dispatch($event->id)->afterCommit();

            return $event;
        });
    }

    private function upsertContact(int $tenantId, array $c): Contact
    {
        // ۰) identity داخلی: provider=internal با external_id=contact_N مستقیم resolve می‌شود
        //    (رویدادهای سیستمی مثل confirm رزرو — نباید contact تکراری بسازد)
        if (($c['provider'] ?? null) === 'internal'
            && str_starts_with((string) ($c['external_id'] ?? ''), 'contact_')) {
            return Contact::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->findOrFail((int) substr((string) $c['external_id'], strlen('contact_')));
        }

        // ۱) با identity خارجی (woocommerce order customer, wordpress user, app uuid)
        if (! empty($c['provider']) && ! empty($c['external_id'])) {
            $identity = ContactIdentity::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('provider', $c['provider'])
                ->where('external_id', (string) $c['external_id'])
                ->first();

            if ($identity) {
                return Contact::withoutGlobalScopes()->findOrFail($identity->contact_id);
            }
        }

        // ۲) با شماره موبایل نرمال‌شده
        $phone = $this->normalizePhone($c['phone'] ?? null);
        $contact = $phone
            ? Contact::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('phone', $phone)->first()
            : null;

        if (! $contact) {
            $contact = Contact::create([
                'tenant_id' => $tenantId,
                'phone' => $phone,
                'email' => $c['email'] ?? null,
                'first_name' => $c['first_name'] ?? null,
                'last_name' => $c['last_name'] ?? null,
                'locale' => $c['locale'] ?? null,
                'country_code' => $c['country_code'] ?? null,
                'city' => $c['city'] ?? null,
                'type' => $c['type'] ?? 'lead',
            ]);
        } else {
            // فقط فیلدهای خالی را پر کن؛ داده موجود overwrite نشود
            $contact->fill(array_filter(Arr::only($c, ['email', 'first_name', 'last_name', 'locale', 'country_code', 'city']),
                fn ($v, $k) => empty($contact->{$k}) && ! empty($v), ARRAY_FILTER_USE_BOTH));
            $contact->save();
        }

        if (! empty($c['provider']) && ! empty($c['external_id'])) {
            ContactIdentity::firstOrCreate([
                'tenant_id' => $tenantId,
                'contact_id' => $contact->id,
                'provider' => $c['provider'],
                'external_id' => (string) $c['external_id'],
            ]);
        }

        return $contact;
    }

    private function normalizePhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }
        $digits = preg_replace('/[^\d+]/', '', $phone);
        // 09xxxxxxxxx → +989xxxxxxxxx
        if (preg_match('/^09\d{9}$/', $digits)) {
            return '+98' . substr($digits, 1);
        }
        if (preg_match('/^9\d{9}$/', $digits)) {
            return '+98' . $digits;
        }

        return str_starts_with($digits, '+') ? $digits : '+' . $digits;
    }
}

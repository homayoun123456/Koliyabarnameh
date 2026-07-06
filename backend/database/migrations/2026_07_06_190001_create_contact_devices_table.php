<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۵/۱۲ — دستگاه‌های اپ بیمار برای کانال push
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->string('platform', 20)->default('android'); // android|ios
            $t->string('device_uuid', 64);                  // شناسه پایدار نصب اپ
            $t->string('push_token', 512)->nullable();      // FCM token
            $t->string('app_version', 20)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'device_uuid']);
            $t->index(['tenant_id', 'contact_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_devices');
    }
};

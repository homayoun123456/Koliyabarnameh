<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۵ و ۱۱ — Messaging / Segments / Broadcasts / Direct Messages
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('key', 80); // low_urine_warning, visit_reminder_24h, referral_invite, ...
            $t->string('channel', 20); // sms|email|whatsapp|push|inapp
            $t->string('locale', 5);
            $t->string('subject')->nullable();
            $t->text('body'); // با placeholderها: {name}, {volume}, {slot_time}
            $t->boolean('is_active')->default(true);
            $t->unique(['tenant_id', 'key', 'channel', 'locale']);
            $t->timestamps();
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->string('channel', 20);
            $t->string('template_key', 80)->nullable();
            $t->string('locale', 5)->nullable();
            $t->string('subject')->nullable();
            $t->text('body');
            $t->string('status', 20)->default('queued'); // queued|sent|delivered|read|failed
            $t->string('provider', 40)->nullable();
            $t->string('provider_message_id')->nullable();
            $t->text('failed_reason')->nullable();
            $t->unsignedTinyInteger('retry_count')->default(0);
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->jsonb('meta')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'contact_id', 'created_at']);
            $t->index(['tenant_id', 'status']);
        });

        Schema::create('direct_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sender_user_id')->nullable()->constrained('users');
            $t->string('channel', 20);
            $t->string('subject')->nullable();
            $t->text('body');
            $t->string('locale', 5)->nullable();
            $t->string('status', 20)->default('queued');
            $t->timestamp('sent_at')->nullable();
            $t->jsonb('meta')->nullable();
            $t->timestamps();
        });

        Schema::create('patient_segments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->text('description')->nullable();
            // نمونه criteria: {"days_after_eswl":{"between":[1,7]},"urine_kpi_yesterday":{"lt":2000},"locale":"ar"}
            $t->jsonb('criteria_json');
            $t->boolean('is_dynamic')->default(true);
            $t->timestamps();
        });

        Schema::create('broadcasts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('segment_id')->nullable()->constrained('patient_segments')->nullOnDelete();
            $t->string('title');
            $t->text('body');
            $t->string('channel', 20);
            $t->string('language_mode', 20)->default('per_recipient'); // per_recipient | fixed
            $t->string('fixed_locale', 5)->nullable();
            $t->string('status', 20)->default('draft'); // draft|scheduled|sending|sent|failed
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('broadcast_recipients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('broadcast_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->string('delivery_status', 20)->default('pending');
            $t->timestamp('delivered_at')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->text('failed_reason')->nullable();
            $t->timestamps();
            $t->unique(['broadcast_id', 'contact_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcast_recipients');
        Schema::dropIfExists('broadcasts');
        Schema::dropIfExists('patient_segments');
        Schema::dropIfExists('direct_messages');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('message_templates');
    }
};

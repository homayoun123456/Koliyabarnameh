<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۴ — Contacts / Events / Integrations
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('first_name')->nullable();
            $t->string('last_name')->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('whatsapp', 20)->nullable();
            $t->string('locale', 5)->nullable(); // ترجیح زبان بیمار؛ null = پیش‌فرض tenant
            $t->string('country_code', 2)->nullable();
            $t->string('city')->nullable();
            $t->string('type', 30)->default('lead'); // lead|patient|customer|companion|subscriber
            $t->string('status', 30)->default('active');
            $t->jsonb('tags')->nullable();
            $t->integer('points_balance')->default(0); // کش‌شده از point_transactions
            $t->boolean('cash_rewards_enabled')->nullable(); // null=پیروی از tenant | true/false=override فردی
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['tenant_id', 'phone']);
            $t->index(['tenant_id', 'type', 'status']);
        });

        Schema::create('contact_identities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->string('provider', 40); // woocommerce|wordpress|app|manual
            $t->string('external_id');
            $t->jsonb('meta')->nullable();
            $t->unique(['tenant_id', 'provider', 'external_id']);
            $t->timestamps();
        });

        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 80); // event taxonomy: eswl_completed, urine_logged, ...
            $t->jsonb('payload')->nullable();
            $t->string('source', 40)->default('system');
            $t->string('idempotency_key')->nullable();
            $t->timestamp('occurred_at');
            $t->timestamps();
            $t->unique(['tenant_id', 'idempotency_key']);
            $t->index(['tenant_id', 'name', 'occurred_at']);
            $t->index(['tenant_id', 'contact_id', 'occurred_at']);
        });

        Schema::create('webhook_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->nullable()->constrained();
            $t->string('source', 40);
            $t->string('endpoint');
            $t->jsonb('headers')->nullable();
            $t->jsonb('body')->nullable();
            $t->string('status', 20)->default('received'); // received|processed|failed|duplicate
            $t->text('error')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'source', 'status']);
        });

        Schema::create('app_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->string('source', 30); // purchase | gift | referral_reward | admin
            $t->string('reference_type')->nullable(); // Reward, Order, ...
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'contact_id', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_subscriptions');
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('events');
        Schema::dropIfExists('contact_identities');
        Schema::dropIfExists('contacts');
    }
};

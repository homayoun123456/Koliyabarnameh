<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۳ — هسته Multi-tenant
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('default_locale', 5)->default('fa'); // fa,tr,en,ar,tk
            $t->string('timezone')->default('Asia/Tehran');
            $t->string('calendar', 10)->default('jalali');   // jalali | gregorian
            $t->string('country_code', 2)->default('IR');
            $t->boolean('cash_rewards_enabled')->default(false); // سوییچ سراسری پاداش نقدی
            $t->jsonb('settings')->nullable(); // branding, review links, channels
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone', 20)->nullable()->unique();
            $t->string('password');
            $t->string('locale', 5)->default('fa');
            $t->boolean('is_super_admin')->default(false);
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('tenant_users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 40); // owner|admin|doctor|operator|marketer
            $t->unique(['tenant_id', 'user_id']);
            $t->timestamps();
        });

        Schema::create('api_keys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('key_hash')->unique();
            $t->jsonb('scopes')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->nullable()->constrained();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('action', 80);
            $t->string('auditable_type')->nullable();
            $t->unsignedBigInteger('auditable_id')->nullable();
            $t->jsonb('changes')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'auditable_type', 'auditable_id']);
        });

        Schema::create('translations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete(); // null = سراسری
            $t->string('group_key', 80);  // ui | template | content | survey | referral
            $t->string('item_key', 120);
            $t->string('locale', 5);
            $t->text('value');
            $t->unique(['tenant_id', 'group_key', 'item_key', 'locale'], 'translations_unique');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('api_keys');
        Schema::dropIfExists('tenant_users');
        Schema::dropIfExists('users');
        Schema::dropIfExists('tenants');
    }
};

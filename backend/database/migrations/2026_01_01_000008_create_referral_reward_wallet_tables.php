<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// ماژول M — Referral & Affiliate + سیستم امتیاز/هدیه اشتراک/کیف پول (نیاز جدید)
return new class extends Migration
{
    public function up(): void
    {
        /*
         * قوانین پاداش قابل تنظیم توسط ادمین در پنل:
         * برای هر رویداد واجد شرایط (نصب، ثبت‌نام، خرید اشتراک، رزرو ویزیت، تکمیل ESWL)
         * ادمین تعیین می‌کند: امتیاز + تعداد روز اشتراک هدیه (۳۰ تا ۳۶۵) + مبلغ نقدی + فعال/غیرفعال
         */
        Schema::create('reward_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            // app_install | signup | subscription_purchase | visit_booked | eswl_completed
            $t->string('qualifying_event', 40);
            $t->string('applies_to', 10)->default('referrer'); // referrer|referred|both
            $t->unsignedInteger('points')->default(0);
            $t->unsignedSmallInteger('gift_subscription_days')->default(30); // 30..365
            $t->unsignedInteger('cash_amount')->default(0); // فقط اگر کیف پول فعال باشد
            $t->string('currency', 3)->default('IRR');
            $t->boolean('is_active')->default(true);
            $t->unique(['tenant_id', 'qualifying_event', 'applies_to']);
            $t->timestamps();
        });

        Schema::create('referral_codes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('owner_type', 20); // contact|affiliate
            $t->unsignedBigInteger('owner_id');
            $t->string('code', 20);
            $t->string('link_slug', 60)->nullable();
            $t->boolean('is_active')->default(true);
            $t->unique(['tenant_id', 'code']);
            $t->index(['owner_type', 'owner_id']);
            $t->timestamps();
        });

        Schema::create('referral_clicks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('referral_code_id')->constrained()->cascadeOnDelete();
            $t->timestamp('clicked_at');
            $t->string('ip_hash', 64)->nullable();
            $t->string('user_agent')->nullable();
            $t->string('landing_page')->nullable();
            $t->boolean('converted')->default(false);
            $t->timestamps();
        });

        Schema::create('referrals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('referral_code_id')->constrained()->cascadeOnDelete();
            $t->string('referrer_type', 20); // contact|affiliate
            $t->unsignedBigInteger('referrer_id');
            $t->foreignId('referred_contact_id')->constrained('contacts')->cascadeOnDelete();
            $t->string('status', 20)->default('pending'); // pending|qualified|rewarded|rejected
            $t->string('attribution_type', 20)->default('first_touch');
            $t->timestamp('attributed_at');
            $t->timestamp('attribution_expires_at'); // پنجره ۳۰ روزه
            // یک referral می‌تواند چند بار در رویدادهای مختلف پاداش بدهد (نصب، سپس خرید، سپس ESWL)
            $t->jsonb('rewarded_events')->nullable(); // ["app_install","signup"]
            $t->jsonb('meta')->nullable();
            $t->unique(['tenant_id', 'referred_contact_id']); // ضدتقلب: هر بیمار فقط یک معرف
            $t->timestamps();
        });

        Schema::create('rewards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('referral_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('reward_rule_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('recipient_contact_id')->constrained('contacts')->cascadeOnDelete();
            $t->string('qualifying_event', 40);
            // subscription_days | points | cash | discount
            $t->string('reward_type', 20);
            $t->unsignedInteger('reward_value');
            $t->string('status', 20)->default('pending'); // pending|granted|expired|revoked
            $t->timestamp('granted_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'recipient_contact_id', 'status']);
        });

        // دفتر کل امتیازها
        Schema::create('point_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->integer('points'); // مثبت = کسب، منفی = خرج
            $t->string('reason', 60); // referral_app_install | redeem_discount | ...
            $t->string('reference_type')->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->integer('balance_after');
            $t->timestamps();
            $t->index(['tenant_id', 'contact_id', 'created_at']);
        });

        // کیف پول - فقط وقتی cash_rewards فعال باشد (tenant یا override فردی)
        Schema::create('wallets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('balance')->default(0);
            $t->string('currency', 3)->default('IRR');
            $t->boolean('is_locked')->default(false);
            $t->unique(['tenant_id', 'contact_id']);
            $t->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $t->string('direction', 6); // credit|debit
            $t->unsignedBigInteger('amount');
            $t->string('reason', 60); // referral_reward|topup|purchase|payout
            $t->string('reference_type')->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->unsignedBigInteger('balance_after');
            $t->timestamps();
        });

        // افیلیت‌های حرفه‌ای (پزشک معرف، اینفلوئنسر، کلینیک همکار)
        Schema::create('affiliates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('type', 20); // doctor|influencer|clinic|other
            $t->string('commission_model', 20)->default('percent'); // percent|fixed|tiered
            $t->jsonb('commission_config_json'); // {"percent":10} | {"fixed":500000} | {"tiers":[...]}
            $t->string('payout_method', 30)->nullable();
            $t->string('status', 20)->default('active');
            $t->timestamps();
        });

        Schema::create('affiliate_commissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $t->foreignId('referral_id')->nullable()->constrained()->nullOnDelete();
            $t->string('source_event', 40);
            $t->unsignedBigInteger('amount');
            $t->string('currency', 3)->default('IRR');
            $t->string('status', 20)->default('pending'); // pending|approved|paid|rejected
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'affiliate_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['affiliate_commissions','affiliates','wallet_transactions','wallets','point_transactions','rewards','referrals','referral_clicks','referral_codes','reward_rules'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};

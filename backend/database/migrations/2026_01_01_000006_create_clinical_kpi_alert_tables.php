<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۹ و ۱۰ — Urine KPI + Clinical Alerts & Escalation
return new class extends Migration
{
    public function up(): void
    {
        // ثبت هر نوبت ادرار
        Schema::create('urine_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->foreignId('care_plan_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('logged_at'); // UTC
            $t->unsignedSmallInteger('volume_ml');
            $t->string('urine_color', 30)->nullable();
            $t->boolean('has_blood')->default(false);
            $t->boolean('has_burning')->default(false);
            $t->unsignedTinyInteger('pain_level')->nullable(); // 0-10
            $t->text('notes')->nullable();
            $t->string('source', 20)->default('app');
            $t->string('client_uuid')->nullable(); // idempotency برای sync آفلاین
            $t->timestamps();
            $t->unique(['tenant_id', 'client_uuid']);
            $t->index(['tenant_id', 'contact_id', 'logged_at']);
        });

        // اسنپ‌شات KPI روزانه (هر شب per timezone tenant محاسبه می‌شود)
        Schema::create('daily_kpi_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->foreignId('care_plan_id')->constrained()->cascadeOnDelete();
            $t->date('kpi_date'); // تاریخ محلی tenant
            $t->unsignedInteger('water_intake_total_ml')->default(0);
            $t->unsignedInteger('urine_output_total_ml')->default(0);
            $t->unsignedSmallInteger('urine_output_target_ml')->default(2000);
            $t->boolean('urine_output_achieved')->default(false);
            $t->decimal('adherence_percent', 5, 2)->nullable();
            $t->unsignedSmallInteger('missed_tasks_count')->default(0);
            $t->unsignedSmallInteger('alerts_count')->default(0);
            $t->unique(['care_plan_id', 'kpi_date']);
            $t->timestamps();
            $t->index(['tenant_id', 'kpi_date', 'urine_output_achieved']);
        });

        Schema::create('clinical_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->foreignId('care_plan_id')->nullable()->constrained()->nullOnDelete();
            // low_urine_output|repeated_low_urine|severe_pain|warning_symptoms|missed_tasks|no_response|high_risk
            $t->string('alert_type', 40);
            $t->string('severity', 10); // info|warning|high|critical
            $t->string('title');
            $t->text('message');
            $t->string('status', 20)->default('open'); // open|acknowledged|resolved
            $t->timestamp('triggered_at');
            $t->timestamp('resolved_at')->nullable();
            $t->foreignId('resolved_by')->nullable()->constrained('users');
            $t->jsonb('meta')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'status', 'severity']);
        });

        // taskهای داخلی تیم (تماس پیگیری، رسیدگی به نارضایتی، ...)
        Schema::create('tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('users');
            $t->string('type', 40); // follow_up_call|review_negative_feedback|kpi_escalation
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('priority', 10)->default('normal'); // low|normal|high|urgent
            $t->string('status', 20)->default('open');
            $t->timestamp('due_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->jsonb('meta')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'status', 'priority']);
        });
    }

    public function down(): void
    {
        foreach (['tasks','clinical_alerts','daily_kpi_snapshots','urine_logs'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};

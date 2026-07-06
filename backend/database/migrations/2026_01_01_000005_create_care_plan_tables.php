<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۸ — Post-ESWL Care Plan Engine (برنامه ۹۰ روزه)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->string('name')->default('Post-ESWL 90-day plan');
            $t->date('starts_on');
            $t->date('ends_on'); // starts + 90
            $t->unsignedSmallInteger('urine_target_ml')->default(2000);
            $t->string('status', 20)->default('active'); // active|completed|paused|cancelled
            $t->jsonb('meta')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'contact_id', 'status']);
        });

        Schema::create('patient_wake_windows', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('care_plan_id')->constrained()->cascadeOnDelete();
            $t->time('wake_time')->default('07:00');
            $t->time('sleep_time')->default('23:00');
            $t->timestamps();
        });

        Schema::create('care_plan_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('care_plan_id')->constrained()->cascadeOnDelete();
            $t->string('type', 40); // water_intake|exercise|log_pain|log_symptoms|log_urine|stone_photo
            $t->string('title');
            $t->text('instructions')->nullable(); // متن پزشک - نرم‌افزار توصیه پزشکی نمی‌سازد
            $t->string('recurrence', 30)->default('hourly_wake'); // hourly_wake|daily|weekly|once
            $t->foreignId('depends_on_task_id')->nullable()->constrained('care_plan_tasks')->nullOnDelete();
            $t->unsignedSmallInteger('delay_after_dependency_minutes')->nullable(); // مثلاً ۲۰ دقیقه بعد آب
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('care_task_occurrences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('care_plan_task_id')->constrained()->cascadeOnDelete();
            $t->timestamp('due_at');
            $t->string('status', 20)->default('pending'); // pending|done|skipped|missed
            $t->timestamps();
            $t->index(['tenant_id', 'care_plan_task_id', 'due_at']);
        });

        Schema::create('care_task_responses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('care_task_occurrence_id')->constrained()->cascadeOnDelete();
            $t->timestamp('responded_at');
            $t->jsonb('data')->nullable(); // {"water_ml":250} | {"pain_level":4}
            $t->string('source', 20)->default('app'); // app|panel|call
            $t->boolean('synced_offline')->default(false);
            $t->timestamps();
        });

        Schema::create('stone_passage_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('care_plan_id')->constrained()->cascadeOnDelete();
            $t->timestamp('reported_at');
            $t->text('description')->nullable();
            $t->timestamps();
        });

        Schema::create('stone_report_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stone_passage_report_id')->constrained()->cascadeOnDelete();
            $t->string('disk')->default('minio');
            $t->string('path');
            $t->timestamps();
        });

        Schema::create('adherence_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('care_plan_id')->constrained()->cascadeOnDelete();
            $t->date('score_date');
            $t->decimal('water_adherence_pct', 5, 2)->nullable();
            $t->decimal('exercise_adherence_pct', 5, 2)->nullable();
            $t->decimal('response_rate_pct', 5, 2)->nullable();
            $t->decimal('overall_pct', 5, 2)->nullable();
            $t->unique(['care_plan_id', 'score_date']);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['adherence_scores','stone_report_images','stone_passage_reports','care_task_responses','care_task_occurrences','care_plan_tasks','patient_wake_windows','care_plans'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};

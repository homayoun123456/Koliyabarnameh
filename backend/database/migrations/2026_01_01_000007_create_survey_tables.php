<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۶ — Survey & Review Automation
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surveys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->jsonb('questions_json'); // چندزبانه از طریق translations
            $t->unsignedSmallInteger('send_after_days')->default(90);
            $t->string('trigger_event', 80)->default('eswl_completed');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('survey_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->string('token')->unique();
            $t->string('status', 20)->default('scheduled'); // scheduled|sent|opened|completed|expired
            $t->timestamp('scheduled_for');
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('survey_responses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('survey_request_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('rating')->nullable(); // 1-5
            $t->text('feedback_text')->nullable();
            $t->string('locale', 5)->nullable();
            $t->jsonb('answers_json')->nullable();
            $t->timestamps();
        });

        Schema::create('ai_analyses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('subject_type');
            $t->unsignedBigInteger('subject_id');
            $t->string('analysis_type', 40); // sentiment|summary|priority
            $t->string('provider', 40)->default('rule_engine'); // fallback بدون AI خارجی
            $t->jsonb('result_json');
            $t->timestamps();
            $t->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['ai_analyses','survey_responses','survey_requests','surveys'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};

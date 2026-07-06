<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۸ — idempotency پاسخ‌های task برای sync آفلاین اپ (مثل urine_logs)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('care_task_responses', function (Blueprint $t) {
            $t->string('client_uuid')->nullable()->after('synced_offline');
            $t->unique(['tenant_id', 'client_uuid']);
        });
    }

    public function down(): void
    {
        Schema::table('care_task_responses', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'client_uuid']);
            $t->dropColumn('client_uuid');
        });
    }
};

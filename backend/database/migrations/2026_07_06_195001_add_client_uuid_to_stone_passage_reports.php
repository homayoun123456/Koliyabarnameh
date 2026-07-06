<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۱۲ — idempotency آپلود عکس سنگ برای sync آفلاین اپ
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stone_passage_reports', function (Blueprint $t) {
            $t->string('client_uuid')->nullable()->after('description');
            $t->unique(['tenant_id', 'client_uuid']);
        });
    }

    public function down(): void
    {
        Schema::table('stone_passage_reports', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'client_uuid']);
            $t->dropColumn('client_uuid');
        });
    }
};

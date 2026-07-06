<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۷ — فلگ‌های ضدتکرار یادآور ویزیت (به‌جای نگه‌داری در notes)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            $t->boolean('reminded_24h')->default(false)->after('hold_expires_at');
            $t->boolean('reminded_2h')->default(false)->after('reminded_24h');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $t) {
            $t->dropColumn(['reminded_24h', 'reminded_2h']);
        });
    }
};

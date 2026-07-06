<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// فاز ۷ — Doctor Scheduling & Availability Engine (ماژول N)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('specialty')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('visit_types', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('doctor_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name'); // مشاوره اولیه | ویزیت تخصصی | پیگیری بعد از ESWL
            $t->unsignedSmallInteger('duration_minutes')->default(15); // مدت هر ویزیت - قابل تنظیم
            $t->unsignedSmallInteger('buffer_minutes')->default(0);
            $t->unsignedInteger('price')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // قالب هفتگی ساعات ویزیت - توسط پزشک/ادمین تنظیم می‌شود
        Schema::create('availability_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('weekday'); // 0=Sunday ... 6=Saturday (ISO per tenant tz)
            $t->time('start_time');
            $t->time('end_time');
            $t->foreignId('visit_type_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('max_visits')->nullable(); // سقف در همین بازه
            $t->date('valid_from')->nullable();
            $t->date('valid_to')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['tenant_id', 'doctor_id', 'weekday']);
        });

        // سقف تعداد ویزیت روزانه - مستقل از اسلات‌های خالی
        Schema::create('daily_capacity_limits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('max_visits_per_day');
            $t->date('effective_from');
            $t->date('effective_to')->nullable();
            $t->timestamps();
        });

        // مرخصی، تعطیلی دستی، بلاک بازه‌ای (کل روز یا بخشی از روز)
        Schema::create('time_offs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30); // holiday|vacation|manual|blocked_range
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->string('reason')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'doctor_id', 'starts_at', 'ends_at']);
        });

        // تعطیلات رسمی per کشور - قابل import
        Schema::create('holiday_calendars', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('country_code', 2);
            $t->string('calendar_type', 20)->default('official'); // official|custom
            $t->date('holiday_date');
            $t->string('title');
            $t->boolean('is_recurring')->default(false);
            $t->timestamps();
            $t->index(['country_code', 'holiday_date']);
        });

        Schema::create('appointments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('visit_type_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('starts_at'); // UTC
            $t->timestamp('ends_at');   // UTC
            // held→booked→confirmed→arrived→completed | no_show | cancelled
            $t->string('status', 20)->default('held');
            $t->string('booked_channel', 20)->default('panel'); // app|panel|phone|web
            $t->timestamp('hold_expires_at')->nullable(); // قفل موقت ۱۰ دقیقه‌ای
            $t->foreignId('booked_by')->nullable()->constrained('users');
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'doctor_id', 'starts_at']);
            $t->index(['tenant_id', 'contact_id', 'starts_at']);
        });

        Schema::create('appointment_waitlist', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->date('preferred_from')->nullable();
            $t->date('preferred_to')->nullable();
            $t->string('status', 20)->default('waiting'); // waiting|offered|booked|expired
            $t->timestamp('notified_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['appointment_waitlist','appointments','holiday_calendars','time_offs','daily_capacity_limits','availability_rules','visit_types','doctors'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};

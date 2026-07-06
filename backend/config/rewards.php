<?php

/*
 * پیش‌فرض‌های سیستم پاداش Referral.
 * این مقادیر فقط seed اولیه هستند؛ نسخه واقعی هر tenant در جدول reward_rules
 * ذخیره می‌شود و ادمین از پنل Filament می‌تواند امتیاز، روزهای هدیه (۳۰ تا ۳۶۵)،
 * مبلغ نقدی و فعال/غیرفعال بودن هر rule را تغییر دهد.
 */
return [
    'attribution_window_days' => 30,
    'attribution_policy' => 'first_touch', // first_touch | last_touch

    // ترتیب سوددهی: نصب < ثبت‌نام < خرید اشتراک < رزرو ویزیت < تکمیل ESWL
    'default_rules' => [
        'app_install' => ['points' => 10, 'gift_subscription_days' => 30, 'cash_amount' => 0],
        'signup' => ['points' => 20, 'gift_subscription_days' => 60, 'cash_amount' => 0],
        'subscription_purchase' => ['points' => 50, 'gift_subscription_days' => 120, 'cash_amount' => 0],
        'visit_booked' => ['points' => 80, 'gift_subscription_days' => 180, 'cash_amount' => 0],
        'eswl_completed' => ['points' => 150, 'gift_subscription_days' => 365, 'cash_amount' => 0],
    ],

    // پاداش نقدی/کیف پول: پیش‌فرض خاموش. tenant می‌تواند روشن کند،
    // و روی هر contact جداگانه قابل override است (فیلد cash_rewards_enabled).
    'cash_rewards_enabled_default' => false,

    'gift_days_min' => 30,   // حداقل ۱ ماه
    'gift_days_max' => 365,  // حداکثر ۱ سال
];

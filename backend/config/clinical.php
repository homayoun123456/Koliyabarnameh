<?php

return [
    'urine_output_daily_target_ml' => 2000,
    'escalation' => [
        'staff_alert_after_consecutive_miss_days' => 2,
        'call_task_after_consecutive_miss_days' => 3,
        'high_risk_pain_level_threshold' => 7,
    ],
    'care_plan_default_duration_days' => 90,
];

<?php

return [
    'platform_admins' => array_filter(explode(',', (string) env('PLATFORM_ADMIN_EMAILS', ''))),
    'sla_hours' => (int) env('DESKFLOW_SLA_HOURS', 24),
    'auto_close_days' => (int) env('DESKFLOW_AUTO_CLOSE_DAYS', 7),
    'report_timezone' => env('DESKFLOW_REPORT_TIMEZONE', 'America/Halifax'),
];

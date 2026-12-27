<?php

return [
    'platform_admins' => array_filter(explode(',', (string) env('PLATFORM_ADMIN_EMAILS', ''))),
];

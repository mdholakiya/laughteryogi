<?php
// SMTP settings are loaded from the project .env file (outside public_html).
require_once dirname(__DIR__) . '/core/env.php';

return array(
    'host' => ly_env('SMTP_HOST', 'smtp.hostinger.com'),
    'port' => (int) ly_env('SMTP_PORT', '465'),
    'encryption' => ly_env('SMTP_ENCRYPTION', 'ssl'),
    'username' => ly_env('SMTP_USERNAME'),
    'password' => ly_env('SMTP_PASSWORD'),
    'from_name' => ly_env('SMTP_FROM_NAME', 'Laughter Yogi')
);

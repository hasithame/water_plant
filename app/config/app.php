<?php

declare(strict_types=1);

return [
    'name' => 'Water Bottle ERP',
    'version' => '1.0.0',
    'url' => 'http://localhost/water_plant/public',
    'timezone' => 'Asia/Colombo',
    'debug' => true,
    'session_name' => 'water_erp_session',
    'csrf_token_name' => '_csrf_token',
    'per_page' => 15,
    'upload_path' => dirname(__DIR__, 2) . '/storage/uploads',
    'log_path' => dirname(__DIR__, 2) . '/storage/logs',
];

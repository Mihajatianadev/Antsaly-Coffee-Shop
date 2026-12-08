<?php
define('DB_PATH', getenv('DB_PATH') ?: dirname(__DIR__) . '/database/app.sqlite');

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
define('APP_BASE_URL', ($scriptDirectory === '.' || $scriptDirectory === '/') ? '' : rtrim($scriptDirectory, '/'));

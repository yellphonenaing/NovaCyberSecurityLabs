<?php
/**
 * Database Configuration
 * NovaShop Security Testing Lab
 */

// Enable global error reporting across the entire web app
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');

define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'novashop');
define('DB_USER', getenv('DB_USER') ?: 'novashop_user');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'novashop_db_pass');

define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'NovaShop Web Security Lab');
define('APP_CURRENCY', '$');

// JWT Secret Key for Cookie-Based Authentication
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'NovaShop_Lab_JWT_Secret_Key_2026_x89!');



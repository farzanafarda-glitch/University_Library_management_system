<?php
/**
 * Global configuration for the University Library Management System
 */

// Database connection settings (XAMPP defaults: root, no password)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_management_system');
define('DB_PORT', 3306);

// Application settings
define('APP_NAME', 'University Library Management System');
define('APP_SHORT', 'UniLibrary');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '/library-management');

// Timezone
date_default_timezone_set('Asia/Dhaka');

// Daily fine rate used by the application (matches the trigger default)
define('DEFAULT_DAILY_FINE', 5.00);

// Session lifetime (seconds)
define('SESSION_LIFETIME', 7200);

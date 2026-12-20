<?php
/**
 * Local Environment Configuration Template
 *
 * INSTRUCTIONS:
 * 1. Copy this file and rename the copy to: config/config.local.php
 * 2. Update the values below with your local MySQL / XAMPP credentials.
 * 3. NEVER commit config/config.local.php to GitHub (it is listed in .gitignore).
 */

return [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'restaurant_db',
    'db_user' => 'root',
    'db_pass' => '',

    // Set to false in production to hide detailed PHP errors from visitors
    'app_debug' => true,

    // Optional: override auto-detected base URL (leave empty string for auto-detect)
    // Example: '/restaurant-management-system'
    'base_url' => '',
];


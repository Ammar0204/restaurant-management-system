<?php
/**
 * Central Application Configuration
 *
 * Loaded by every entry point in Spice Garden.
 * Keeps database credentials out of Git by reading config/config.local.php
 * (gitignored) or environment variables first.
 */

declare(strict_types=1);

if (defined('SPICE_GARDEN_CONFIG_LOADED')) {
    return;
}
define('SPICE_GARDEN_CONFIG_LOADED', true);

// Set Sri Lanka timezone (UTC+05:30)
date_default_timezone_set('Asia/Colombo');

// Absolute path to the project root folder
define('ROOT_PATH', dirname(__DIR__));

// Load local secret config if present (this file is gitignored)
$localConfigFile = __DIR__ . '/config.local.php';
$localConfig = is_file($localConfigFile) ? (require $localConfigFile) : [];
if (!is_array($localConfig)) {
    $localConfig = [];
}

// Helper to read local config -> env var -> default
$cfg = static function (string $key, string $envKey, mixed $default) use ($localConfig): mixed {
    if (array_key_exists($key, $localConfig) && $localConfig[$key] !== null) {
        return $localConfig[$key];
    }
    $envVal = getenv($envKey);
    return ($envVal !== false && $envVal !== '') ? $envVal : $default;
};

// Database Settings (XAMPP defaults used only if config.local.php & env vars are not set)
define('DB_HOST', (string) $cfg('db_host', 'DB_HOST', '127.0.0.1'));
define('DB_PORT', (string) $cfg('db_port', 'DB_PORT', '3306'));
define('DB_NAME', (string) $cfg('db_name', 'DB_NAME', 'restaurant_db'));
define('DB_USER', (string) $cfg('db_user', 'DB_USER', 'root'));
define('DB_PASS', (string) $cfg('db_pass', 'DB_PASS', ''));

// Application Settings
define('APP_NAME', 'Spice Garden');
define('APP_TAGLINE', 'Authentic Sri Lankan & Contemporary Dining');
define('APP_DEBUG', (bool) $cfg('app_debug', 'APP_DEBUG', false));
define('CURRENCY_CODE', 'LKR');
define('DELIVERY_FEE_LKR', 350.00);
define('FREE_DELIVERY_THRESHOLD_LKR', 5000.00);

// Upload Settings
define('FOOD_UPLOAD_DIR', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'food');
define('FOOD_UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 MB max upload size

// Error reporting discipline: never leak raw PHP errors to end users in production
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// Auto-detect BASE_URL reliably (works in htdocs subfolder, Windows junction, or root vhost)
$configuredBase = rtrim((string) $cfg('base_url', 'APP_BASE_URL', ''), '/');
if ($configuredBase !== '') {
    define('BASE_URL', $configuredBase);
} else {
    $detectedBase = '';
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $scriptFile = $_SERVER['SCRIPT_FILENAME'] ?? '';

    $realRoot = realpath(ROOT_PATH);
    $realScript = $scriptFile !== '' ? realpath($scriptFile) : false;

    if ($realRoot !== false && $realScript !== false) {
        $normRoot = rtrim(str_replace('\\', '/', $realRoot), '/');
        $normScript = str_replace('\\', '/', $realScript);

        if (stripos($normScript, $normRoot . '/') === 0) {
            $relativeScript = substr($normScript, strlen($normRoot)); // e.g. /admin/menu/index.php
            if ($relativeScript !== '' && str_ends_with(strtolower($scriptName), strtolower($relativeScript))) {
                $detectedBase = substr($scriptName, 0, strlen($scriptName) - strlen($relativeScript));
            }
        }
    }

    define('BASE_URL', rtrim($detectedBase, '/'));
}

/**
 * Build an application URL relative to BASE_URL.
 */
function app_url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return BASE_URL . '/' . $cleanPath;
}

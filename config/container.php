<?php
/**
 * CIS HRMS - central, environment-driven configuration.
 *
 * Every value is read from an environment variable via getenv().
 * When a variable is NOT set, the legacy value that used to be hard-coded
 * in the individual config files is used instead (config/legacy_defaults.php),
 * so existing XAMPP / cPanel / Ubuntu installs behave exactly as before.
 *
 * Never put real passwords or keys in this file.
 */

if (defined('CIS_CONTAINER_CONFIG_LOADED')) {
    return;
}
define('CIS_CONTAINER_CONFIG_LOADED', true);

if (!function_exists('env_value')) {
    function env_value($key, $default = null)
    {
        $value = getenv($key);

        if ($value === false) {
            return $default;
        }

        return $value;
    }
}

/**
 * Legacy (pre-container) value, used only when the environment variable is absent.
 * The legacy file is optional: container images should not ship it and must
 * supply every value through the environment instead.
 */
function cis_legacy_default($section, $key, $default = null)
{
    static $legacy = null;

    if ($legacy === null) {
        $file = __DIR__ . '/legacy_defaults.php';
        $legacy = is_file($file) ? (array) include $file : array();
    }

    return isset($legacy[$section][$key]) ? $legacy[$section][$key] : $default;
}

/**
 * Database settings for a connection profile.
 *
 *   main       - config.php (main HRMS app)
 *   staff      - staff/config.php (same DB as main)
 *   rit_cisapp - hostel/config.php, admin_room.php (production name of the main DB)
 *   spayroll   - student/config.php, bs/config.php
 *
 * Returns array('host', 'user', 'password', 'name', 'port'); port is int or null
 * (null = mysqli default port, which is what the legacy 3-argument connects used).
 */
function cis_db_settings($profile = 'main')
{
    $env_map = array(
        'main'       => array('DB_HOST', 'DB_USER', 'DB_PASSWORD', 'DB_NAME', 'DB_PORT'),
        'staff'      => array('DB_HOST', 'DB_USER', 'DB_PASSWORD', 'DB_NAME', 'DB_PORT'),
        'rit_cisapp' => array('DB_HOST', 'DB_USER', 'DB_PASSWORD', 'DB_NAME', 'DB_PORT'),
        'spayroll'   => array('DB_HOST', 'SPAYROLL_DB_USER', 'SPAYROLL_DB_PASSWORD', 'SPAYROLL_DB', 'DB_PORT'),
    );

    if (!isset($env_map[$profile])) {
        throw new InvalidArgumentException('Unknown database profile: ' . $profile);
    }

    list($host_var, $user_var, $password_var, $name_var, $port_var) = $env_map[$profile];

    $port = env_value($port_var, cis_legacy_default($profile, 'port'));

    return array(
        'host'     => env_value($host_var, cis_legacy_default($profile, 'host')),
        'user'     => env_value($user_var, cis_legacy_default($profile, 'user')),
        'password' => env_value($password_var, cis_legacy_default($profile, 'password')),
        'name'     => env_value($name_var, cis_legacy_default($profile, 'name')),
        'port'     => ($port === null || $port === '') ? null : (int) $port,
    );
}

/**
 * Site URL compatibility: APP_BASE_URL (when set and non-empty) overrides
 * basic_setup_tb.site_url; otherwise the database value is returned unchanged.
 * The database value has no trailing slash, so one is stripped from the override.
 */
function cis_site_url($database_site_url)
{
    $site_url = getenv('APP_BASE_URL');

    if ($site_url === false || $site_url === '') {
        // preserve existing database behaviour
        return $database_site_url;
    }

    return rtrim($site_url, '/');
}

/**
 * Key used by encrypt()/decrypt() in password.php for stored user passwords.
 * APP_ENCRYPTION_KEY MUST equal the existing key until a re-encryption
 * migration exists; a different value makes every stored password unreadable.
 */
function cis_encryption_key()
{
    $key = env_value('APP_ENCRYPTION_KEY', cis_legacy_default('app', 'encryption_key'));

    if ($key === null || $key === '') {
        error_log('CIS config: APP_ENCRYPTION_KEY is not set and no legacy default is available');
    }

    return $key;
}

$cis_main_db = cis_db_settings('main');

if (!defined('APP_ENV'))      define('APP_ENV', env_value('APP_ENV', 'production'));
if (!defined('DB_HOST'))      define('DB_HOST', $cis_main_db['host']);
if (!defined('DB_PORT'))      define('DB_PORT', $cis_main_db['port'] === null ? 3306 : $cis_main_db['port']);
if (!defined('DB_NAME'))      define('DB_NAME', $cis_main_db['name']);
if (!defined('DB_USER'))      define('DB_USER', $cis_main_db['user']);
if (!defined('DB_PASSWORD'))  define('DB_PASSWORD', $cis_main_db['password']);
if (!defined('APP_TIMEZONE')) define('APP_TIMEZONE', env_value('APP_TIMEZONE', 'Asia/Kolkata'));

unset($cis_main_db);

// Only apply the timezone when it is explicitly provided, so pages that rely on
// the php.ini default (before they set ADMIN_TIME_ZONE) keep their current behaviour.
if (getenv('APP_TIMEZONE') !== false && in_array(APP_TIMEZONE, timezone_identifiers_list(), true)) {
    date_default_timezone_set(APP_TIMEZONE);
}

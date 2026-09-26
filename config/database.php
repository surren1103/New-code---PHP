<?php
/**
 * CIS HRMS - reusable mysqli connection helper.
 *
 * Not yet wired into the legacy config files (they keep their own
 * mysqli_connect() calls and error handling so behaviour is unchanged).
 * Intended for new code and for later refactoring phases.
 *
 * Error messages never include the password.
 */

require_once __DIR__ . '/container.php';

if (!function_exists('get_db_connection')) {
    function get_db_connection(
        $host = null,
        $user = null,
        $password = null,
        $database = null,
        $port = null
    ) {
        $defaults = cis_db_settings('main');

        $host = $host ?? $defaults['host'];
        $user = $user ?? $defaults['user'];
        $password = $password ?? $defaults['password'];
        $database = $database ?? $defaults['name'];
        $port = (int) ($port ?? $defaults['port'] ?? 3306);

        try {
            $db = new mysqli($host, $user, $password, $database, $port);
        } catch (mysqli_sql_exception $e) {
            // PHP 8.1+ throws by default; the message contains no password.
            error_log(sprintf(
                'Database connection failed (%s@%s:%d/%s): %s',
                $user, $host, $port, $database, $e->getMessage()
            ));
            throw new RuntimeException('Database connection failed');
        }

        if ($db->connect_errno) {
            error_log(sprintf(
                'Database connection failed (%s@%s:%d/%s): %s',
                $user, $host, $port, $database, $db->connect_error
            ));
            throw new RuntimeException('Database connection failed');
        }

        return $db;
    }
}

if (!function_exists('get_db_connection_for')) {
    /**
     * Connection for a named profile (see cis_db_settings() in container.php).
     */
    function get_db_connection_for($profile = 'main')
    {
        $settings = cis_db_settings($profile);

        return get_db_connection(
            $settings['host'],
            $settings['user'],
            $settings['password'],
            $settings['name'],
            $settings['port'] ?? 3306
        );
    }
}

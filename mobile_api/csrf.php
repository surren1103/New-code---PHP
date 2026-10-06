<?PHP
/* Session-bound CSRF token for the mobile write endpoints (send it back in the X-CSRF-Token header of every POST). */
require __DIR__ . '/_bootstrap.php';
api_require_login();
api_out(array('ok' => true, 'csrf_token' => api_csrf_token()));

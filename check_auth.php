<?php
/**
 * check_auth.php
 * Include this at the top of protected pages.
 * If the user is not signed in, redirects them to login.php.
 * Patterned after MCA_2026.
 */

require_once __DIR__ . '/auth.php';

require_login();

<?php
/**
 * PHPStan bootstrap: defines WordPress/plugin constants that are resolved at
 * runtime but absent from the wordpress-stubs package.
 */

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

if (!defined('WP_PLUGIN_DIR')) {
    define('WP_PLUGIN_DIR', __DIR__ . '/');
}

if (!defined('HOUR_IN_SECONDS')) {
    define('HOUR_IN_SECONDS', 3600);
}

if (!defined('THUNAY_AUDIT_TRAIL_MONITOR_FILE')) {
    define('THUNAY_AUDIT_TRAIL_MONITOR_FILE', __DIR__ . '/thunay-audit-trail-monitor.php');
}

if (!defined('THUNAY_AUDIT_TRAIL_MONITOR_VERSION')) {
    define('THUNAY_AUDIT_TRAIL_MONITOR_VERSION', '0.1.0');
}

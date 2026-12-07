<?php
// Isolated test doubles for the storefront module. Never touches WordPress, customers or providers.
define('ABSPATH', __DIR__ . '/');
define('TT_LOOKS_DIR', dirname(__DIR__, 2) . '/takeaway-theme/assets/looks/');
define('TT_STOREFRONT_DIR', dirname(__DIR__, 2) . '/takeaway-theme/inc/storefront/');
$GLOBALS['options'] = [];
function tt_test_reset(): void { $GLOBALS['options'] = []; }

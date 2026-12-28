<?php
/**
 * support/config.php
 * Portable configuration for the standalone Support Ticket Portal.
 *
 * Drop the `support/` folder into ANY PHP project:
 *  - Inside KUKU Saloon ERP: auto-detects ../config/database.php & ../api/tickets/
 *  - Inside another project: edit $SUPPORT_API_BASE and $SUPPORT_BRAND below.
 */

$SUPPORT_BRAND    = 'Support Center';
$SUPPORT_API_BASE = '../api/tickets/';

if (file_exists(__DIR__ . '/../config/database.php')) {
    require_once __DIR__ . '/../config/database.php';
    $SUPPORT_BRAND    = appName(getDB());
    $SUPPORT_API_BASE = APP_BASE . 'api/tickets/';
}

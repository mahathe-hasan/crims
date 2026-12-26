<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/admin_permissions.php';
require_once __DIR__ . '/admin_activity.php';

crims_require_admin($conn, '../auth/login.php');
crims_enforce_admin_route_permission($conn);
crims_auto_track_admin_activity($conn);
?>
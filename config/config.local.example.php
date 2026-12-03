<?php

// Copy this file to config/config.local.php and adjust the values for your
// machine. config.local.php is gitignored, so these settings never get
// committed or deployed.
//
// Values returned here act as fallbacks when the matching environment
// variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS) are not set, and
// they take precedence over the built-in defaults in config.php. This is the
// recommended way to run the site on a machine whose MySQL/MariaDB listens
// on a non-default port (for example XAMPP MariaDB configured on 3307).
return [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'skillsphere',
    'db_user' => 'root',
    'db_pass' => '',
];

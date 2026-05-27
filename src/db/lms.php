<?php

use mysqli;
/* $_ENV = parse_ini_file(__DIR__ . "/../../.env"); */

try {

    /* $db = new \mysqli($_ENV["HOSTNAME"], $_ENV["USERNAME"], $_ENV["PASSWORD"], $_ENV["DATABASE_NAME"]); */
    // this is stupid
    /* $db = new \mysqli("simpl-mysql-server.mysql.database.azure.com", "simpl_admin", "!geladinggeladunggelaladung123", "lms"); */
    $db = new mysqli("db", "root", "", "lms");
    /* $db = new mysqli("db", "root", "", "lms"); */
} catch (Exception $e) {
    throw $e;
}

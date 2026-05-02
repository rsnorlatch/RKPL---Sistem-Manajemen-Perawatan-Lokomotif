<?php

/* $_ENV = parse_ini_file(__DIR__ . "/../../.env"); */

/* $db = new \mysqli($_ENV["HOSTNAME"], $_ENV["USERNAME"], $_ENV["PASSWORD"], $_ENV["DATABASE_NAME"]); */
// this is stupid
$db = new \mysqli("simpl-server.mysql.database.azure.com", "fpvafegwuo", "!admin123", "lms");
/* $db = new \mysqli("localhost", "root", "", "lms"); */

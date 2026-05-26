<?php

namespace lms\feature\login\endpoint;

require_once __DIR__ . "/../../../../vendor/autoload.php";
require_once __DIR__ . "/../../../bootstrap/session_bootstrap.php";

use lms\feature\login\LogoutHandler;

$handler = new LogoutHandler();

$handler->handle();

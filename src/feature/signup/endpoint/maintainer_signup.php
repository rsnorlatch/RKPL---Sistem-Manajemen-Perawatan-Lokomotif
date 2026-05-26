<?php

namespace lms\feature\signup\endpoint;

require_once __DIR__ . "/../../../../vendor/autoload.php";
require_once __DIR__ . "/../../../db/lms.php";

use lms\feature\setting\persistence\MySqlUserPreferenceRepository;
use lms\feature\setting\persistence\RolePreference;
use lms\feature\signup\persistence\MySqlMaintainerRepository;
use lms\feature\signup\SignUpHandler;
use lms\feature\signup\SignUpResult;

$username = $_GET['username'];
$email = $_GET['email'];
$password = $_GET['password'];

$maintainer = new MySqlMaintainerRepository($db);
$preferences = new MySqlUserPreferenceRepository($db, RolePreference::Maintainer);
$sign_in_handler = new SignUpHandler($maintainer, $preferences);

$sign_in_handler->handle($username, $email, $password);
$status = $sign_in_handler->handle($username, $email, $password);

switch ($status) {
    case SignUpResult::Success:
        header("Location: ../../../../front-end/login.php?status=account_creation_success");
        break;

    case SignUpResult::UsernameTaken:
        header("Location: ../../../../front-end/sign_up.php?status=username_or_email_taken");
        break;
}

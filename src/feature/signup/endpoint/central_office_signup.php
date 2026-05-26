<?php

namespace lms\feature\signup\endpoint;

require_once __DIR__ . "../../../../../vendor/autoload.php";
require_once __DIR__ . "../../../../../src/db/lms.php";

use lms\feature\setting\persistence\MySqlUserPreferenceRepository;
use lms\feature\setting\persistence\RolePreference;
use lms\feature\signup\persistence\MySqlCentralOfficeRepository;
use lms\feature\signup\SignUpHandler;
use lms\feature\signup\SignUpResult;

$username = $_GET['username'];
$email = $_GET['email'];
$password = $_GET['password'];

$central_office = new MySqlCentralOfficeRepository($db);
$preference = new MySqlUserPreferenceRepository($db, RolePreference::CentralOffice);
$sign_in_handler = new SignUpHandler($central_office, $preference);

$sign_in_handler->handle($username, $email, $password);

switch ($status) {
    case SignUpResult::Success:
        header("Location: ../../../../front-end/login.php?status=account_creation_success");
        break;

    case SignUpResult::UsernameTaken:
        header("Location: ../../../../front-end/sign_up.php?status=username_or_email_taken");
        break;
}

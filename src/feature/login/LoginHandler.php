<?php

namespace lms\feature\login;

require_once __DIR__ . "../../../../vendor/autoload.php";
require_once __DIR__ . "/../../bootstrap/session_bootstrap.php";

use lms\feature\login\InMemoryLoginHandlerBuilder;
use lms\feature\setting\entities\IUserPreferenceRepository;
use lms\feature\signup\entities\Driver;
use lms\feature\signup\entities\Maintainer;
use lms\feature\signup\entities\CentralOffice;
use lms\feature\signup\entities\ICentralOfficeRepository;
use lms\feature\signup\entities\IDriverRepository;
use lms\feature\signup\entities\IMaintainerRepository;

use lms\feature\signup\persistence\MySqlCentralOfficeRepository;
use lms\feature\signup\persistence\MySqlDriverRepository;
use lms\feature\signup\persistence\MySqlMaintainerRepository;

use mysqli;

enum LoginResult
{
    case DriverLoginSuccess;
    case MaintainerLoginSuccess;
    case CentralOfficeLoginSuccess;
    case UsernameOrPasswordIncorrect;
    case UserNotFound;
}

class LoginHandler
{
    private IDriverRepository $_driver;
    private IMaintainerRepository $_maintainer;
    private ICentralOfficeRepository $_central_office;

    function __construct(IDriverRepository $_driver, IMaintainerRepository $_maintainer, ICentralOfficeRepository $_central_office)
    {
        $this->_driver = $_driver;
        $this->_maintainer = $_maintainer;
        $this->_central_office = $_central_office;
    }

    public static function create_inmemory()
    {
        return new InMemoryLoginHandlerBuilder();
    }

    public static function create_mysql(mysqli $db)
    {
        return new LoginHandler(
            new MySqlDriverRepository($db),
            new MySqlMaintainerRepository($db),
            new MySqlCentralOfficeRepository($db)
        );
    }

    function handle(string $username, string $password): LoginResult
    {
        $users = array_merge($this->_driver->getAll(), $this->_maintainer->getAll(), $this->_central_office->getAll());

        $target_user = array_filter($users, function (Driver|Maintainer|CentralOffice $u) use ($username, $password) {
            return $u->name == $username && $u->password == $password;
        });

        if ($target_user == null)
            return LoginResult::UsernameOrPasswordIncorrect;


        $target_user = array_values($target_user);
        $_SESSION['user_id'] = array_shift($target_user)->id;
        $_SESSION['user'] = $username;
        $_SESSION['is_logged_in'] = true;

        if ($this->_driver->getByUsername($username) != null) {
            $_SESSION['user_is_driver'] = true;
            return LoginResult::DriverLoginSuccess;
        } else if ($this->_maintainer->getByUsername($username) != null) {
            $_SESSION['user_is_maintainer'] = true;
            return LoginResult::MaintainerLoginSuccess;
        } else if ($this->_central_office->getByUsername($username) != null) {
            $_SESSION['user_is_central_office'] = true;
            return LoginResult::CentralOfficeLoginSuccess;
        } else {
            return LoginResult::UserNotFound;
        }
    }
}

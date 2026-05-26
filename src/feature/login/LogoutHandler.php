<?php

namespace lms\feature\login;

class LogoutHandler
{
    function handle()
    {
        session_unset();
        header("Location: ../../../../front-end/login.php");
        exit;
    }
}

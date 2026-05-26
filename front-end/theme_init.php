<?php
require_once __DIR__ . "/../src/bootstrap/session_bootstrap.php";

// Default
$theme = $_SESSION['theme'] ?? 'Light';
$lang  = $_SESSION['language'] ?? 'Indonesia';

// Body class untuk dark mode
$bodyClass = ($theme === 'Dark') ? 'dark' : '';

// Fungsi bantuan label bilingual
function __($indonesia, $english)
{
    global $lang;
    return ($lang === 'English') ? $english : $indonesia;
}


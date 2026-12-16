<?php
require 'config/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
require_csrf();
session_unset();
session_destroy();
header('Location: login.php');
exit;

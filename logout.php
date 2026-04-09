<?php
require_once 'functions.php';
session_destroy();
setcookie('remember_login', '', time() - 3600, '/');
header('Location: login.php');
exit();

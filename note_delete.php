<?php
require_once 'functions.php';
requireAuth();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    deleteNote($_SESSION['user_login'], $id);
}

header('Location: notes.php');
exit();

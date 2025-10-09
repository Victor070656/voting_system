<?php
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $matric_number = trim($_POST['matric_number']);
    $password = trim($_POST['password']);

    $auth = new Auth();

    if ($auth->login($matric_number, $password)) {
        header('Location: election_dashboard.php');
        exit();
    } else {
        header('Location: index.php?error=1');
        exit();
    }
} else {
    header('Location: index.php');
    exit();
}
?>
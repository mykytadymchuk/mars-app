<?php

session_start();

require_once __DIR__ . '/../../services/databaseConnect.php';
require_once __DIR__ . '/accessFunctions.php';

$username = trim($_POST["username"] ?? "");
$password = trim($_POST["password"] ?? "");

$user = $usersCollection->findOne([
    "Логін" => $username
]);

if ($user && password_verify($password, $user["Пароль"])) {
    $user = activeUserAccount($user, $employeesCollection);
} else {
    $user = null;
}

if ($user) {
    session_regenerate_id(true);
    $_SESSION["logged_in"] = true;
    $_SESSION["username"] = $user["Логін"];
    $_SESSION["role"] = $user["Роль"];
    $_SESSION["user_id"] = (string) $user["_id"];

    header("Location: /../main.php");
    exit;

} else {

    header("Location: /../login.php?error=invalid_credentials");
    exit;
}

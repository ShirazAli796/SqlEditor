<?php

include('../../../includes.php');

$host = $_POST['host'];
$user = $_POST['user'];
$password = $_POST['password'];
$port = $_POST['port'];


try {
    $database = Database::getAllDatabases($host, $user, $password);
    Response(200, "success", "", ["data" => $database]);
} catch (\Throwable $th) {
    Response(500, "Failed", $th->getMessage());
}
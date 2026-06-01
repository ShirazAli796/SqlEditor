<?php

include("../../../includes.php");

$host = $_POST["host"] ?? '';
$user = $_POST["user"] ?? '';
$password = $_POST["password"] ?? '';
$port = $_POST["port"] ?? '';
$db = $_POST["db"] ?? '';


session_start();

$_SESSION["DB_HOST"] = $host;
$_SESSION["DB_USER"] = $user ;
$_SESSION["DB_PASSWORD"] = $password;
$_SESSION["DB_NAME"] = $db;


try {
    $Replica = new Database($host, $user, $password, $db);
    $tables = [];

    $r = $Replica->query("SHOW TABLES");

    $tables_data = $Replica->get($r) ;
    foreach ($tables_data as $arr) {
        $tableName = array_values($arr)[0]; 
        $tables[$tableName] = ['name' => $tableName, 'columns' => []];
    }

    $esc = $Replica->escape($db);

    $r = $Replica->query("SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = '$esc'
    ORDER BY TABLE_NAME, ORDINAL_POSITION");

    $tables_columns = $Replica->get($r);
    foreach ($tables_columns as $arr) {
        $tables[$arr['TABLE_NAME']]['columns'][] = [
            'name' => $arr['COLUMN_NAME'],
            'type' => strtoupper($arr['DATA_TYPE']), 
        ];
    }

    $data['data'] = array_values($tables);
    echo Response(200, "Connected", "Database connected.", $data);

} catch (\Throwable $th) {
    echo Response(500, "Error", $th->getMessage());
}
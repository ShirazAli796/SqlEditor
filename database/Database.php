<?php


class Database
{

    public $connection;

    public function __construct($host, $name, $password, $database)
    {

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $this->connection = mysqli_connect($host, $name, $password, $database);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("DB connection failed: " . $e->getMessage());
        }

    }

    public function query($qy)
    {
        $results = mysqli_query($this->connection, $qy);
        if (!$results) {
            throw new Exception("Mysql Error: " . mysqli_error($this->connection));
        }
        return $results;
    }


    public function get($results){

         $data = [];
        while ($row = mysqli_fetch_assoc($results)) {
            $data[] = $row;
        }
        return $data;

    }

    public static function getAllDatabases($host, $username, $password)
    {

        $data = [];
        $conn = mysqli_connect($host, $username, $password);
        $r = mysqli_query($conn, "SHOW DATABASES");

        while ($row = mysqli_fetch_assoc($r)) {
            $data[] = $row["Database"];
        }

        return $data;

    }

    public function escape($value)
    {
        return mysqli_real_escape_string($this->connection, $value);
    }

    public function queryUnbuffered($qy)
{
    $results = mysqli_query($this->connection, $qy, MYSQLI_USE_RESULT);
    if (!$results) {
        throw new Exception("Mysql Error: " . mysqli_error($this->connection));
    }
    return $results;
}

}
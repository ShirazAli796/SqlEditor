<?php

define("FILE_LOCATION", __DIR__ . "/../logs.log");
include(__DIR__ . "/../includes.php");

class Logger
{

    public static function log($status, $message, $time_date_format = "y-m-d H:i:s.v", $include_timestamp = true)
    {
        $date = new DateTime();
        $format = '[' . $date->format($time_date_format) . '] ' . $status . " | " . $message;
        file_put_contents(FILE_LOCATION, $format . PHP_EOL, FILE_APPEND);
    }


    public function read()
    {



    }

}
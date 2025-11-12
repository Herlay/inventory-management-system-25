<?php


define("DB_HOST", "localhost");
define("DB_NAME", "inventory_db");
define("DB_USER", "root");
define("DB_PASS", "");


define("APP_NAME", "Inventory & Sales System");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443 ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];


$projectFolder = basename(__DIR__); 
define("BASE_URL", $protocol . $host . '/' . $projectFolder . '/');

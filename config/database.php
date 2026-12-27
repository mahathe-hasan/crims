<?php
require_once __DIR__ . '/security.php';

/* ===========================
   Bangladesh Time Zone
=========================== */
date_default_timezone_set('Asia/Dhaka');

$host = "localhost";
$dbname = "crims_db";
$user = "root";
$pass = "";

try{

    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
    $conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

}catch(PDOException $e){

    error_log("CRIMS DB Connection Failed: " . $e->getMessage());
    if (function_exists('crims_render_error')) {
        crims_render_error(503, false, 'Service temporarily unavailable. Please try again later.');
    }
    http_response_code(503);
    die("Service temporarily unavailable. Please try again later.");

}

?>

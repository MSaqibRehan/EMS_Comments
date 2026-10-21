<?php
date_default_timezone_set('Asia/Karachi');
require_once __DIR__ . '/config/db.php';


function db_connect(){
    static $conn;
    if(!$conn){
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        mysqli_query($conn, "SET time_zone = '+05:00'");
        if(!$conn){
            die('DB connect error: '.mysqli_connect_error());
        }
        
        mysqli_set_charset($conn, 'utf8mb4');
    }
    return $conn;
}

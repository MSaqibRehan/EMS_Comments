<?php
require_once __DIR__ . '/config/db.php';

function db_connect(){
    static $conn;
    if(!$conn){
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if(!$conn){
            die('DB connect error: '.mysqli_connect_error());
        }
        mysqli_set_charset($conn, 'utf8mb4');
    }
    return $conn;
}

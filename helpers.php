<?php
session_start();
require_once __DIR__ . '/db.php';

function is_logged_in(){
    return isset($_SESSION['user_id']);
}

function current_user(){
    if(!is_logged_in()) return null;
    return ['id'=>$_SESSION['user_id'],'name'=>$_SESSION['user_name'],'role'=>$_SESSION['user_role']];
}

function require_login(){
    if(!is_logged_in()){
        header('Location: auth/login.php');
        exit;
    }
}

<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: http://localhost/Gosafe_client/landing_page/login.html");
    exit();
}
?>
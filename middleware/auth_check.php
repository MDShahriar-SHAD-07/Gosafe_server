<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../../Gosafe_client/landing_page/login.html");
    exit();
}
?>
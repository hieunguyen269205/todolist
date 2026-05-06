<?php
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}
if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'){
    header("Location: admin_dashboard.php");
    exit;
}

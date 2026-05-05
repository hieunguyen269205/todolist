<?php
session_start();
include('conn.php');
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];
$sql="DELETE FROM note WHERE id=? AND user_id=?";
$stmt=$conn->prepare($sql);
$stmt->bind_param("ii",$id,$user_id);
$stmt->execute();
header("Location:index_note.php");
exit;
?>
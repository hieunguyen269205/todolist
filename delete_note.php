<?php
session_start();
include('conn.php');
$id=$_GET['id'];
$user_id = $_SESSION['user_id'];
$sql="DELETE FROM note WHERE id=? AND user_id=?";
$stmt=$conn->prepare($sql);
$stmt->bind_param("ii",$id,$user_id);
$stmt->execute();
header("Location:index_note.php");
?>
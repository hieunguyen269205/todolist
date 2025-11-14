<?php
session_start(); 
include("conn.php");
$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];
$sql="SELECT*FROM note Where user_id=? ORDER BY id DESC";
$stmt=$conn->prepare($sql);
if (!$stmt) {
    die("Lỗi prepare: " . $conn->error);
}
$stmt->bind_param("i",$user_id);
$stmt->execute();
$result=$stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <a href="index.php">Quay về </a> /
    <a href="add_note.php">Thêm note</a>
    <br>
    <br>
    <?php
    while($row=$result->fetch_assoc()){
        echo'<div>';
        echo'<a href="view_note.php?id='.$row['id'].'">';
        echo'<a href="view_note.php?id='.$row['id'].'">';
        echo $row['title'];
        echo '</a>';
        echo'/';
        echo'<a href="delete_note.php?id='.$row['id'].'">';
        echo"Xóa";
        echo '</a>';
        echo '<div><small>' . $row['create_at'] . '</small></div>';
         echo '</div>';
    }

    ?>
</body>
</html>
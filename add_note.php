<?php
session_start();
include('conn.php');
$user_id = $_SESSION['user_id'];
if(isset($_POST['add'])){
    $title=$_POST['title'];
    $content=$_POST['content'];

    $sql="INSERT INTO note(user_id,title,content) VALUES(?,?,?)";
    $stmt=$conn->prepare($sql);
    $stmt->bind_param("iss",$user_id,$title,$content);
    $stmt->execute();
    header("Location: index_note.php");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <form method="post">
    <input type="text" name="title" placeholder="Tiêu đề"><br><br>
    <textarea name="content" placeholder="Nội dung"></textarea><br><br>
    <button type="submit" name="add">Lưu</button>
</form>
</body>
</html>
<?php
session_start();
include("conn.php");
if(isset($_POST['login'])){
    $username=$_POST['username'];
    $password=$_POST['password'];
    $sql="SELECT id,username,password FROM user Where username=?";
    $stmt=$conn->prepare($sql);
    $stmt->bind_param("s",$username);
    $stmt->execute();
    $result=$stmt->get_result();
    if($result->num_rows>0){
        $row=$result->fetch_assoc();
    }
    if ($password == $row['password']){
        $_SESSION["user_id"] = $row['id'];
        $_SESSION["username"] = $row['username'];
        header("Location: index.php");

        exit;
    }
    else{
        echo"Sai mật khẩu hoặc tên đăng nhập";
    }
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
        <input type="text" name="username" id=""><br>
        <input type="text" name="password" id=""><br>
        <button type="submit" name="login">Đăng nhập</button><br>
        <a href="register.php">Register</a>
    </form>
</body>
</html>
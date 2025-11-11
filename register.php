<?php
include("conn.php");
if(isset($_POST['register'])){
    $username=$_POST['username'];
    $password=$_POST['password'];
    $sql="SELECT id,username,password FROM user Where username=?";
    $stmt=$conn->prepare($sql);
    $stmt->bind_param("s",$username);
    $stmt->execute();
    $result=$stmt->get_result();
    if($result->num_rows>0){
    echo"Username đã tồn tại";
    }
    else{
    $insert_sql="INSERT INTO user(username,password) VALUES (?,?)";
    $insert_stmt=$conn->prepare($insert_sql);
    $insert_stmt->bind_param("ss",$username,$password);
    if($insert_stmt->execute()){
        echo"Đăng ký thành công";
    }
    else{
        echo"Đăng ký thất bại vui lòng thử lại";
    }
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
        <button type="submit" name="register">Đăng Ký</button><br>
        <a href="login.php">Login</a>
    </form>
</body>
</html>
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
    header("Location:login.php");
    exit;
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
    <link rel="stylesheet" href="css.css">
</head>
<body>
       <div class="container">
        <div class="login-card">
            <div class="header">
                <div class="logo">❤️</div>
                <h1>Quản lý cuộc sống </h1>
                <p>Quản lý cuộc sống của bạn một cách thông minh</p>
            </div>

            <form method="POST" action="">

                <div class="form-group">
                    <label for="username">Tên đăng ký</label>
                    <input type="text" id="username" name="username" placeholder="Nhập tên đăng nhập" required>
                </div>

                <div class="form-group">
                    <label for="password">Mật khẩu</label>
                    <input type="password" id="password" name="password" placeholder="Nhập mật khẩu" required>
                </div>
                <button type="submit" name="register" class="login-btn">Đăng Ký</button>

                <div class="divider">
                    <span>hoặc</span>
                </div>

                <div class="register-link">
                    Quay lại <a href="login.php">Đăng nhập</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
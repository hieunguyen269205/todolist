<?php
session_start();
include("conn.php");

if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];
    $sql = "SELECT id, username, password FROM user WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0){
        $row = $result->fetch_assoc();
        if($password == $row['password']){
            $_SESSION["user_id"] = $row['id'];
            $_SESSION["username"] = $row['username'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Sai mật khẩu hoặc tên đăng nhập";
        }
    } else {
        $error = "Tên đăng nhập không tồn tại";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Chi Tiêu - Đăng Nhập</title>
    <link rel="stylesheet" href="css.css">
</head>
<body>
    <div class="container">
        <div class="login-card">
            <div class="header">
                <div class="logo">💰</div>
                <h1>Quản Lý Chi Tiêu</h1>
                <p>Quản lý tài chính của bạn một cách thông minh</p>
            </div>

            <form method="POST" action="">
                <!-- Display error message nếu đăng nhập thất bại -->
                <?php if(isset($error)): ?>
                <div class="error-message show"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="username">Tên đăng nhập</label>
                    <input type="text" id="username" name="username" placeholder="Nhập tên đăng nhập" required>
                </div>

                <div class="form-group">
                    <label for="password">Mật khẩu</label>
                    <input type="password" id="password" name="password" placeholder="Nhập mật khẩu" required>
                </div>

                <div class="remember-forgot">
                    <a href="forgot-password.php">Quên mật khẩu?</a>
                </div>

                <button type="submit" name="login" class="login-btn">Đăng Nhập</button>

                <div class="divider">
                    <span>hoặc</span>
                </div>

                <div class="register-link">
                    Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

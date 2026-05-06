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
        $error = "Tên đăng nhập đã tồn tại";
    }
    else{
        $insert_sql="INSERT INTO user(username,password,pin,role) VALUES (?,?,'0000','client')";
        $insert_stmt=$conn->prepare($insert_sql);
        $insert_stmt->bind_param("ss",$username,$password);
        if($insert_stmt->execute()){
            $new_id = $conn->insert_id;
            $new_code = 'EW' . str_pad($new_id, 6, '0', STR_PAD_LEFT);
            $up = $conn->prepare("UPDATE user SET user_code = ? WHERE id = ?");
            $up->bind_param("si", $new_code, $new_id);
            $up->execute();
            header("Location:login.php");
            exit;
        }
        else{
            $error = "Đăng ký thất bại, vui lòng thử lại";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E Wallet - Đăng Ký</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white text-gray-800 font-sans antialiased min-h-screen flex items-center justify-center">

    <div class="w-full max-w-sm px-6">
        <div class="text-center mb-8">
            <div class="w-12 h-12 bg-gray-900 rounded-xl flex items-center justify-center text-white text-xl font-bold tracking-wider mx-auto mb-4">E</div>
            <h1 class="text-xl font-semibold text-gray-900 tracking-tight">E Wallet</h1>
            <p class="text-sm text-gray-500 mt-1">Tạo tài khoản mới</p>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
            <form method="POST" action="" class="space-y-4">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-1.5">Tên đăng nhập</label>
                    <input type="text" id="username" name="username" placeholder="Nhập tên đăng nhập" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1.5">Mật khẩu</label>
                    <input type="password" id="password" name="password" placeholder="Nhập mật khẩu" required 
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                </div>

                <?php if(isset($error)): ?>
                <div class="text-xs text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2"><?= $error ?></div>
                <?php endif; ?>

                <button type="submit" name="register" 
                    class="w-full px-4 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">
                    Đăng Ký
                </button>
            </form>

            <div class="relative my-5">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-100"></div>
                </div>
                <div class="relative flex justify-center text-xs">
                    <span class="bg-white px-3 text-gray-400">hoặc</span>
                </div>
            </div>

            <a href="login.php" 
                class="block w-full px-4 py-2.5 border border-gray-200 text-gray-700 text-sm font-medium rounded-xl text-center hover:border-gray-300 hover:bg-gray-50 transition-colors">
                Quay lại đăng nhập
            </a>
        </div>
    </div>

</body>
</html>

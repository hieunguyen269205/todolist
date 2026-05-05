<?php
session_start();
include("conn.php");

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];

$msg = '';
$err = '';

// Lấy thông tin user
$uStmt = $conn->prepare("SELECT user_code, pin FROM user WHERE id = ?");
$uStmt->bind_param("i", $user_id);
$uStmt->execute();
$uInfo = $uStmt->get_result()->fetch_assoc();
$user_code = $uInfo['user_code'] ?? '';
$user_pin = $uInfo['pin'] ?? '0000';

// Đổi PIN
if(isset($_POST['change_pin'])){
    $old_pin = $_POST['old_pin'];
    $new_pin = $_POST['new_pin'];
    $confirm_pin = $_POST['confirm_pin'];

    if($old_pin !== $user_pin){
        $err = "Mã PIN cũ không chính xác.";
    } elseif(strlen($new_pin) < 4 || strlen($new_pin) > 6){
        $err = "Mã PIN phải có 4-6 ký tự.";
    } elseif($new_pin !== $confirm_pin){
        $err = "Mã PIN mới không khớp.";
    } else {
        $stmt = $conn->prepare("UPDATE user SET pin = ? WHERE id = ?");
        $stmt->bind_param("si", $new_pin, $user_id);
        $stmt->execute();
        $msg = "Đổi mã PIN thành công.";
        $user_pin = $new_pin;
    }
}

// Đổi mật khẩu
if(isset($_POST['change_password'])){
    $old_pass = $_POST['old_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    $pStmt = $conn->prepare("SELECT password FROM user WHERE id = ?");
    $pStmt->bind_param("i", $user_id);
    $pStmt->execute();
    $current_pass = $pStmt->get_result()->fetch_assoc()['password'];

    if($old_pass !== $current_pass){
        $err = "Mật khẩu cũ không chính xác.";
    } elseif(strlen($new_pass) < 4){
        $err = "Mật khẩu mới phải có ít nhất 4 ký tự.";
    } elseif($new_pass !== $confirm_pass){
        $err = "Mật khẩu mới không khớp.";
    } else {
        $stmt = $conn->prepare("UPDATE user SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $new_pass, $user_id);
        $stmt->execute();
        $msg = "Đổi mật khẩu thành công.";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>E Wallet - Tài khoản</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white text-gray-800 font-sans antialiased">

    <!-- Navigation -->
    <nav class="border-b border-gray-100">
        <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-gray-900 rounded-lg flex items-center justify-center text-white text-sm font-bold tracking-wider">E</div>
                <span class="text-lg font-semibold tracking-tight text-gray-900">E Wallet</span>
            </div>
            <div class="flex items-center gap-6">
                <div class="hidden md:flex items-center gap-1 text-sm text-gray-500">
                    <span class="w-2 h-2 rounded-full bg-gray-300"></span>
                    <span class="ml-2">Xin chào,</span>
                    <span class="font-medium text-gray-900"><?= htmlspecialchars($username) ?></span>
                </div>
                <div class="flex items-center gap-1">
                    <a href="index.php" class="px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors">Trang chủ</a>
                    <a href="index_note.php" class="px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors">Ghi chú</a>
                    <a href="dashboard.php" class="px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors">Chi tiêu</a>
                    <a href="account.php" class="px-4 py-2 text-sm font-medium text-gray-900 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">Tài khoản</a>
                </div>
                <a href="login.php" class="ml-2 px-4 py-2 text-sm font-medium text-gray-500 border border-gray-200 rounded-lg hover:border-gray-300 hover:text-gray-900 transition-colors">Đăng xuất</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-2xl mx-auto px-6 py-10">

        <h1 class="text-2xl font-semibold text-gray-900 tracking-tight mb-8">Tài khoản của bạn</h1>

        <?php if($msg): ?>
        <div class="mb-6 text-sm text-green-700 bg-green-50 border border-green-100 rounded-xl px-4 py-3"><?= $msg ?></div>
        <?php endif; ?>
        <?php if($err): ?>
        <div class="mb-6 text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-4 py-3"><?= $err ?></div>
        <?php endif; ?>

        <!-- My Code Card -->
        <div class="bg-gray-900 rounded-2xl p-6 text-white text-center mb-8">
            <div class="text-xs text-gray-400 uppercase tracking-wider mb-2">Mã E Wallet</div>
            <div class="text-3xl font-bold tracking-widest font-mono mb-2"><?= htmlspecialchars($user_code) ?></div>
            <p class="text-sm text-gray-400">Dùng mã này để nhận tiền từ ngườii khác</p>
        </div>

        <div class="space-y-6">
            <!-- Change PIN -->
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Đổi mã PIN</h2>
                <form method="post" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Mã PIN cũ</label>
                        <input type="password" name="old_pin" required maxlength="6" 
                            class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Mã PIN mới (4-6 số)</label>
                        <input type="password" name="new_pin" required maxlength="6" 
                            class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Xác nhận mã PIN mới</label>
                        <input type="password" name="confirm_pin" required maxlength="6" 
                            class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    </div>
                    <button type="submit" name="change_pin" 
                        class="px-6 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">Cập nhật PIN</button>
                </form>
            </div>

            <!-- Change Password -->
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Đổi mật khẩu</h2>
                <form method="post" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Mật khẩu cũ</label>
                        <input type="password" name="old_password" required 
                            class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Mật khẩu mới</label>
                        <input type="password" name="new_password" required 
                            class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Xác nhận mật khẩu mới</label>
                        <input type="password" name="confirm_password" required 
                            class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    </div>
                    <button type="submit" name="change_password" 
                        class="px-6 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">Cập nhật mật khẩu</button>
                </form>
            </div>
        </div>

    </main>

</body>
</html>

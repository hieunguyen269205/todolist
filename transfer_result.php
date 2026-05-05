<?php
session_start();
include("conn.php");

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];

$status = $_GET['status'] ?? '';
$message = $_GET['message'] ?? '';
$amount = isset($_GET['amount']) ? (float)$_GET['amount'] : 0;
$receiver = $_GET['receiver'] ?? '';
$code = $_GET['code'] ?? '';
$from_account = $_GET['from_account'] ?? '';

$isSuccess = $status === 'success';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>E Wallet - Kết quả giao dịch</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white text-gray-800 font-sans antialiased min-h-screen flex items-center justify-center">

    <div class="w-full max-w-md px-6">
        <div class="bg-white border border-gray-100 rounded-2xl p-8 shadow-[0_2px_8px_rgba(0,0,0,0.04)] text-center">
            <?php if($isSuccess): ?>
                <div class="w-16 h-16 bg-gray-900 rounded-full flex items-center justify-center mx-auto mb-5">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <h1 class="text-xl font-semibold text-gray-900 tracking-tight mb-2">Chuyển tiền thành công</h1>
                <p class="text-sm text-gray-500 mb-6">Giao dịch của bạn đã được xử lý thành công.</p>

                <div class="bg-gray-50 rounded-xl p-5 text-left mb-6 space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Số tiền</span>
                        <span class="font-semibold text-gray-900"><?= number_format($amount, 0, ',', '.') ?> VND</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Ngườii nhận</span>
                        <span class="font-medium text-gray-900"><?= htmlspecialchars($receiver) ?></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Mã ngườii nhận</span>
                        <span class="font-mono text-gray-900"><?= htmlspecialchars($code) ?></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Thờii gian</span>
                        <span class="text-gray-900"><?= date('d/m/Y H:i') ?></span>
                    </div>
                </div>
            <?php else: ?>
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-5">
                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
                <h1 class="text-xl font-semibold text-gray-900 tracking-tight mb-2">Giao dịch thất bại</h1>
                <p class="text-sm text-gray-500 mb-6"><?= htmlspecialchars($message) ?: 'Đã có lỗi xảy ra, vui lòng thử lại.' ?></p>
            <?php endif; ?>

            <a href="index.php" class="block w-full px-4 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">
                Quay lại trang chủ
            </a>
        </div>
    </div>

</body>
</html>

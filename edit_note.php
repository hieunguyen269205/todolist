<?php
session_start();
include('conn.php');

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

$id = $_GET['id'];
$sql = "SELECT * FROM note WHERE id=? AND user_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    header("Location: index_note.php");
    exit;
}

if (isset($_POST['edit'])) {
    $title = $_POST['title'];
    $content = $_POST['content'];

    $sql = "UPDATE note SET title=?, content=? WHERE id=? AND user_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssii", $title, $content, $id, $user_id);

    if ($stmt->execute()) {
        header("Location: index_note.php");
        exit;
    } else {
        $error = "Cập nhật thất bại: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E Wallet - Sửa ghi chú</title>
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
                    <a href="index_note.php" class="px-4 py-2 text-sm font-medium text-gray-900 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">Ghi chú</a>
                    <a href="dashboard.php" class="px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors">Chi tiêu</a>
                    <a href="account.php" class="px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors">Tài khoản</a>
                </div>
                <a href="login.php" class="ml-2 px-4 py-2 text-sm font-medium text-gray-500 border border-gray-200 rounded-lg hover:border-gray-300 hover:text-gray-900 transition-colors">Đăng xuất</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-2xl mx-auto px-6 py-10">
        <a href="index_note.php" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-900 transition-colors mb-6">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            Quay lại
        </a>

        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
            <h1 class="text-xl font-semibold text-gray-900 tracking-tight mb-6">Sửa ghi chú</h1>
            <?php if(isset($error)): ?>
            <div class="mb-4 text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-4 py-3"><?= $error ?></div>
            <?php endif; ?>
            <form method="post" class="space-y-5">
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 mb-1.5">Tiêu đề</label>
                    <input type="text" id="title" name="title" value="<?= htmlspecialchars($row['title']) ?>" placeholder="Nhập tiêu đề..." required
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                </div>
                <div>
                    <label for="content" class="block text-sm font-medium text-gray-700 mb-1.5">Nội dung</label>
                    <textarea id="content" name="content" rows="8" placeholder="Nhập nội dung ghi chú..." required
                        class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all resize-none"><?= htmlspecialchars($row['content']) ?></textarea>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" name="edit" class="px-6 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">Cập nhật</button>
                    <a href="index_note.php" class="px-6 py-2.5 border border-gray-200 text-gray-600 text-sm font-medium rounded-xl hover:border-gray-300 hover:text-gray-900 transition-colors">Hủy</a>
                </div>
            </form>
        </div>
    </main>

</body>
</html>

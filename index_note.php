<?php
session_start(); 
include("conn.php");

// Kiểm tra login
if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];

// Lấy params tìm kiếm và sắp xếp
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Xác định ORDER BY
$order_by = "ORDER BY id DESC";
switch($sort){
    case "oldest": $order_by = "ORDER BY id ASC"; break;
    case "title_asc": $order_by = "ORDER BY title ASC"; break;
    case "title_desc": $order_by = "ORDER BY title DESC"; break;
}

// Chuẩn bị SQL
if($search != ""){
    $sql = "SELECT * FROM note WHERE user_id=? AND title LIKE ? $order_by";
    $stmt = $conn->prepare($sql);
    if(!$stmt) die("Lỗi prepare: " . $conn->error);
    $like_search = "%$search%";
    $stmt->bind_param("is", $user_id, $like_search);
}else{
    $sql = "SELECT * FROM note WHERE user_id=? $order_by";
    $stmt = $conn->prepare($sql);
    if(!$stmt) die("Lỗi prepare: " . $conn->error);
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E Wallet - Ghi chú</title>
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
    <main class="max-w-6xl mx-auto px-6 py-10">

        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900 tracking-tight">Ghi chú</h1>
                <p class="mt-1 text-sm text-gray-500">Quản lý ghi chú cá nhân</p>
            </div>
            <a href="add_note.php" 
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Thêm ghi chú
            </a>
        </div>

        <!-- Search & Sort -->
        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)] mb-8">
            <form method="get" class="flex flex-col sm:flex-row gap-4">
                <input type="text" name="search" placeholder="Tìm kiếm tiêu đề..." value="<?= htmlspecialchars($search) ?>" 
                    class="flex-1 px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                <select name="sort" 
                    class="px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all appearance-none cursor-pointer sm:w-48">
                    <option value="newest" <?= ($sort=='newest') ? 'selected' : '' ?>>Mới nhất</option>
                    <option value="oldest" <?= ($sort=='oldest') ? 'selected' : '' ?>>Cũ nhất</option>
                    <option value="title_asc" <?= ($sort=='title_asc') ? 'selected' : '' ?>>Tên A → Z</option>
                    <option value="title_desc" <?= ($sort=='title_desc') ? 'selected' : '' ?>>Tên Z → A</option>
                </select>
                <button type="submit" 
                    class="px-6 py-2.5 border border-gray-200 text-gray-700 text-sm font-medium rounded-xl hover:border-gray-300 hover:bg-gray-50 transition-colors">
                    Tìm kiếm
                </button>
            </form>
        </div>

        <!-- Notes Grid -->
        <?php if($result->num_rows > 0): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php while($row = $result->fetch_assoc()): ?>
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)] hover:shadow-[0_4px_12px_rgba(0,0,0,0.06)] transition-shadow group">
                <a href="view_note.php?id=<?= $row['id'] ?>" class="block">
                    <h2 class="text-base font-semibold text-gray-900 mb-2 line-clamp-2 group-hover:text-gray-700 transition-colors"><?= htmlspecialchars($row['title']) ?></h2>
                    <p class="text-sm text-gray-500 mb-4 line-clamp-3"><?= htmlspecialchars(mb_substr($row['content'], 0, 120)) ?><?= mb_strlen($row['content']) > 120 ? '...' : '' ?></p>
                </a>
                <div class="flex items-center justify-between pt-4 border-t border-gray-50">
                    <span class="text-xs text-gray-400"><?= date('d/m/Y H:i', strtotime($row['create_at'])) ?></span>
                    <div class="flex items-center gap-2">
                        <a href="view_note.php?id=<?= $row['id'] ?>" 
                            class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">Xem</a>
                        <a href="delete_note.php?id=<?= $row['id'] ?>" 
                            onclick="return confirm('Bạn chắc chắn muốn xóa?')"
                            class="px-3 py-1.5 text-xs font-medium text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors">Xóa</a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="bg-white border border-gray-100 rounded-2xl p-16 shadow-[0_2px_8px_rgba(0,0,0,0.04)] text-center">
            <div class="w-12 h-12 bg-gray-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
            <p class="text-sm text-gray-500">Chưa có ghi chú nào</p>
            <p class="text-xs text-gray-400 mt-1">Thêm ghi chú mới để bắt đầu</p>
        </div>
        <?php endif; ?>

    </main>

</body>
</html>

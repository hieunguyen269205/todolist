<?php
session_start();
include("conn.php");

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];

// User info
$uStmt = $conn->prepare("SELECT user_code, pin, balance FROM user WHERE id = ?");
$uStmt->bind_param("i", $user_id);
$uStmt->execute();
$uInfo = $uStmt->get_result()->fetch_assoc();
$user_code = $uInfo['user_code'] ?? '';
$user_pin = $uInfo['pin'] ?? '0000';
$user_balance = (float)($uInfo['balance'] ?? 0);

// Recalculate balance from transactions
$balStmt = $conn->prepare("SELECT 
    COALESCE(SUM(CASE WHEN type IN ('income','transfer_in') THEN amount ELSE 0 END),0) as total_in,
    COALESCE(SUM(CASE WHEN type IN ('expense','transfer_out') THEN amount ELSE 0 END),0) as total_out
    FROM transactions WHERE user_id = ?");
$balStmt->bind_param("i", $user_id);
$balStmt->execute();
$bal = $balStmt->get_result()->fetch_assoc();
$user_balance = (float)$bal['total_in'] - (float)$bal['total_out'];

// Update balance cache
$upBal = $conn->prepare("UPDATE user SET balance = ? WHERE id = ?");
$upBal->bind_param("di", $user_balance, $user_id);
$upBal->execute();

// --- Todo Logic ---
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'id_desc';
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$order_by = "id DESC";
switch($sort){
    case 'deadline_asc': $order_by = "deadline ASC"; break;
    case 'deadline_desc': $order_by = "deadline DESC"; break;
    case 'status_done': $order_by = "is_done ASC"; break;
    case 'status_pending': $order_by = "is_done DESC"; break;
    case 'id_asc': $order_by = "id ASC"; break;
}

if(isset($_POST['add'])){
    $title = $_POST['title']; $deadline = $_POST['deadline'];
    $stmt = $conn->prepare("INSERT INTO todo(user_id, title, deadline) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $title, $deadline);
    $stmt->execute();
    header("Location: index.php?sort=$sort&keyword=".urlencode($keyword)); exit;
}
if(isset($_POST['update'])){
    $edit_id = (int)$_POST['edit_id']; $title = $_POST['title']; $deadline = $_POST['deadline'];
    $stmt = $conn->prepare("UPDATE todo SET title=?, deadline=? WHERE id=? AND user_id=?");
    $stmt->bind_param("ssii", $title, $deadline, $edit_id, $user_id);
    $stmt->execute();
    header("Location: index.php?sort=$sort&keyword=".urlencode($keyword)); exit;
}
if(isset($_GET['delete'])){
    $del_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM todo WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $del_id, $user_id);
    $stmt->execute();
    header("Location: index.php?sort=$sort&keyword=".urlencode($keyword)); exit;
}
if(isset($_GET['done'])){
    $done_id = (int)$_GET['done'];
    $stmt = $conn->prepare("UPDATE todo SET is_done=1 WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $done_id, $user_id);
    $stmt->execute();
    header("Location: index.php?sort=$sort&keyword=".urlencode($keyword)); exit;
}

$edit_data = null;
if(isset($_GET['edit'])){
    $edit_id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM todo WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
}

$stmt = $conn->prepare("SELECT * FROM todo WHERE user_id=? AND title LIKE ? ORDER BY $order_by");
$sk = "%$keyword%";
$stmt->bind_param("is", $user_id, $sk);
$stmt->execute();
$todos = $stmt->get_result();

// --- Stats ---
$pendingStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM todo WHERE user_id=? AND is_done=0");
$pendingStmt->bind_param("i", $user_id);
$pendingStmt->execute();
$pendingTasks = (int)$pendingStmt->get_result()->fetch_assoc()['cnt'];

$monthStmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM transactions WHERE user_id=? AND type='expense' AND MONTH(transaction_date)=MONTH(CURRENT_DATE()) AND YEAR(transaction_date)=YEAR(CURRENT_DATE())");
$monthStmt->bind_param("i", $user_id);
$monthStmt->execute();
$monthExpense = (float)$monthStmt->get_result()->fetch_assoc()['total'];

$incomeStmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM transactions WHERE user_id=? AND type='income' AND MONTH(transaction_date)=MONTH(CURRENT_DATE()) AND YEAR(transaction_date)=YEAR(CURRENT_DATE())");
$incomeStmt->bind_param("i", $user_id);
$incomeStmt->execute();
$monthIncome = (float)$incomeStmt->get_result()->fetch_assoc()['total'];

// --- Recent Transactions ---
$txStmt = $conn->prepare("SELECT t.*, c.name as category_name FROM transactions t LEFT JOIN categories c ON t.category_id = c.id WHERE t.user_id=? ORDER BY t.transaction_date DESC, t.created_at DESC LIMIT 20");
$txStmt->bind_param("i", $user_id);
$txStmt->execute();
$recentTx = $txStmt->get_result();

// --- Categories ---
$catStmt = $conn->prepare("SELECT * FROM categories WHERE user_id=? ORDER BY type, name");
$catStmt->bind_param("i", $user_id);
$catStmt->execute();
$categories = $catStmt->get_result();

// --- Transfer receiver check ---
$receiver = null;
if(isset($_POST['check_receiver'])){
    $rCode = trim($_POST['receiver_code']);
    $rStmt = $conn->prepare("SELECT id, username, user_code FROM user WHERE user_code = ? AND id != ?");
    $rStmt->bind_param("si", $rCode, $user_id);
    $rStmt->execute();
    $receiver = $rStmt->get_result()->fetch_assoc();
    if(!$receiver){
        header("Location: transfer_result.php?status=error&message=".urlencode("Không tìm thấy ngườii nhận với mã code này."));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>E Wallet - Trang chủ</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white text-gray-800 font-sans antialiased">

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
                <span class="mx-2 text-gray-200">|</span>
                <span class="text-xs text-gray-400 font-mono"><?= htmlspecialchars($user_code) ?></span>
            </div>
            <div class="flex items-center gap-1">
                <a href="index.php" class="px-4 py-2 text-sm font-medium text-gray-900 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">Trang chủ</a>
                <a href="index_note.php" class="px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors">Ghi chú</a>
                <a href="dashboard.php" class="px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors">Chi tiêu</a>
                <a href="account.php" class="px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors">Tài khoản</a>
            </div>
            <a href="login.php" class="ml-2 px-4 py-2 text-sm font-medium text-gray-500 border border-gray-200 rounded-lg hover:border-gray-300 hover:text-gray-900 transition-colors">Đăng xuất</a>
        </div>
    </div>
</nav>

<main class="max-w-6xl mx-auto px-6 py-10">

    <!-- Widgets -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-gray-400 uppercase tracking-wider">Số dư</span>
                <div class="w-8 h-8 bg-gray-900 rounded-lg flex items-center justify-center text-white">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= number_format($user_balance, 0, ',', '.') ?> <span class="text-sm font-normal text-gray-500">VND</span></div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-gray-400 uppercase tracking-wider">Thu nhập tháng</span>
                <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center text-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/></svg>
                </div>
            </div>
            <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= number_format($monthIncome, 0, ',', '.') ?> <span class="text-sm font-normal text-gray-500">VND</span></div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-gray-400 uppercase tracking-wider">Chi tiêu tháng</span>
                <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center text-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/></svg>
                </div>
            </div>
            <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= number_format($monthExpense, 0, ',', '.') ?> <span class="text-sm font-normal text-gray-500">VND</span></div>
        </div>

        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-medium text-gray-400 uppercase tracking-wider">Công việc</span>
                <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center text-gray-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                </div>
            </div>
            <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= $pendingTasks ?></div>
            <div class="mt-2 text-xs text-gray-400">Cần hoàn thành</div>
        </div>
    </div>

    <!-- Transfer + Code -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-10">
        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
            <h2 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                Chuyển tiền
            </h2>
            <div id="transferAlert" class="hidden mb-4 text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-4 py-3"></div>
            <?php if(!$receiver): ?>
            <form method="post" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Mã ngườii nhận</label>
                    <input type="text" name="receiver_code" placeholder="Nhập mã E Wallet..." required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                </div>
                <button type="submit" name="check_receiver" class="w-full px-4 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">Tiếp tục</button>
            </form>
            <?php else: ?>
            <div class="mb-4 p-4 bg-gray-50 rounded-xl border border-gray-100">
                <div class="text-xs text-gray-500 mb-1">Ngườii nhận</div>
                <div class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($receiver['username']) ?></div>
                <div class="text-xs text-gray-400 font-mono mt-0.5"><?= htmlspecialchars($receiver['user_code']) ?></div>
            </div>
            <form id="transferForm" method="post" class="space-y-4">
                <input type="hidden" name="to_code" value="<?= htmlspecialchars($receiver['user_code']) ?>">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Số tiền</label>
                    <input type="number" name="transfer_amount" min="1000" required placeholder="Nhập số tiền..." class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Mã PIN</label>
                    <input type="password" name="transfer_pin" required placeholder="Nhập mã PIN" maxlength="6" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    <div class="mt-1 text-xs text-gray-400">Nhập mã PIN đã đăng ký</div>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit" id="transferBtn" class="flex-1 px-4 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors flex items-center justify-center gap-2">
                        <span id="transferBtnText">Xác nhận chuyển</span>
                        <svg id="transferSpinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </button>
                    <a href="index.php" class="px-4 py-2.5 border border-gray-200 text-gray-600 text-sm font-medium rounded-xl hover:border-gray-300 hover:text-gray-900 transition-colors text-center">Hủy</a>
                </div>
            </form>
            <script>
            document.getElementById('transferForm').addEventListener('submit', async function(e) {
                e.preventDefault();
                const alertBox = document.getElementById('transferAlert');
                const btn = document.getElementById('transferBtn');
                const btnText = document.getElementById('transferBtnText');
                const spinner = document.getElementById('transferSpinner');
                alertBox.classList.add('hidden');
                btn.disabled = true;
                btnText.textContent = 'Đang xử lý...';
                spinner.classList.remove('hidden');
                try {
                    const res = await fetch('api_transfer.php', {method:'POST', body:new FormData(this)});
                    const data = await res.json();
                    if(data.success){ window.location.href = data.redirect_url; }
                    else { alertBox.textContent = data.message; alertBox.classList.remove('hidden'); btn.disabled=false; btnText.textContent='Xác nhận chuyển'; spinner.classList.add('hidden'); }
                } catch(err) { alertBox.textContent='Lỗi kết nối'; alertBox.classList.remove('hidden'); btn.disabled=false; btnText.textContent='Xác nhận chuyển'; spinner.classList.add('hidden'); }
            });
            </script>
            <?php endif; ?>
        </div>

        <div class="bg-gray-900 rounded-2xl p-6 text-white flex flex-col justify-center items-center text-center">
            <div class="text-xs text-gray-400 uppercase tracking-wider mb-2">Mã E Wallet của bạn</div>
            <div class="text-3xl font-bold tracking-widest font-mono mb-3"><?= htmlspecialchars($user_code) ?></div>
            <p class="text-sm text-gray-400">Chia sẻ mã này để nhận tiền từ ngườii khác</p>
        </div>
    </div>

    <!-- Main Grid: Todo + Transactions -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left: Todo Forms -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <?php if($edit_data): ?>
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Sửa công việc</h2>
                    <form method="post" class="space-y-4">
                        <input type="hidden" name="edit_id" value="<?= $edit_data['id'] ?>">
                        <input type="text" name="title" value="<?= htmlspecialchars($edit_data['title']) ?>" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                        <input type="datetime-local" name="deadline" value="<?= date('Y-m-d\TH:i', strtotime($edit_data['deadline'])) ?>" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                        <div class="flex gap-3">
                            <button type="submit" name="update" class="flex-1 px-4 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">Cập nhật</button>
                            <a href="index.php" class="px-4 py-2.5 border border-gray-200 text-gray-600 text-sm font-medium rounded-xl hover:border-gray-300 transition-colors">Hủy</a>
                        </div>
                    </form>
                <?php else: ?>
                    <h2 class="text-lg font-semibold text-gray-900 mb-4">Thêm công việc</h2>
                    <form method="post" class="space-y-4">
                        <input type="text" name="title" placeholder="Nhập công việc..." required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                        <input type="datetime-local" name="deadline" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                        <button type="submit" name="add" class="w-full px-4 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            Thêm công việc
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Tìm kiếm & Sắp xếp</h2>
                <form method="get" class="space-y-4">
                    <input type="text" name="keyword" placeholder="Tìm kiếm công việc..." value="<?= htmlspecialchars($keyword) ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    <select name="sort" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all appearance-none cursor-pointer">
                        <option value="id_desc" <?= $sort=='id_desc'?'selected':'' ?>>Mới nhất</option>
                        <option value="id_asc" <?= $sort=='id_asc'?'selected':'' ?>>Cũ nhất</option>
                        <option value="deadline_asc" <?= $sort=='deadline_asc'?'selected':'' ?>>Deadline tăng dần</option>
                        <option value="deadline_desc" <?= $sort=='deadline_desc'?'selected':'' ?>>Deadline giảm dần</option>
                        <option value="status_done" <?= $sort=='status_done'?'selected':'' ?>>Chưa làm trước</option>
                        <option value="status_pending" <?= $sort=='status_pending'?'selected':'' ?>>Hoàn thành trước</option>
                    </select>
                    <button type="submit" class="w-full px-4 py-2.5 border border-gray-200 text-gray-700 text-sm font-medium rounded-xl hover:border-gray-300 hover:bg-gray-50 transition-colors">Áp dụng</button>
                </form>
            </div>
        </div>

        <!-- Right: Tabs -->
        <div class="lg:col-span-2">
            <div class="bg-white border border-gray-100 rounded-2xl shadow-[0_2px_8px_rgba(0,0,0,0.04)] overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-50 flex items-center justify-between">
                    <div class="flex items-center gap-1 bg-gray-100 rounded-lg p-1">
                        <button id="tabBtnTodo" onclick="switchTab('todo')" class="px-4 py-1.5 text-sm font-medium rounded-md bg-white text-gray-900 shadow-sm transition-all">Công việc</button>
                        <button id="tabBtnTx" onclick="switchTab('tx')" class="px-4 py-1.5 text-sm font-medium rounded-md text-gray-500 hover:text-gray-900 transition-all">Giao dịch</button>
                    </div>
                    <span id="tabCount" class="text-xs font-medium text-gray-400 uppercase tracking-wider"><?= $todos->num_rows ?> công việc</span>
                </div>

                <div id="tabContentTodo">
                <?php if($todos->num_rows > 0): ?>
                    <div class="divide-y divide-gray-50">
                        <?php while($row = $todos->fetch_assoc()):
                            $now = date('Y-m-d H:i:s'); $isOverdue = !$row['is_done'] && $row['deadline'] < $now;
                        ?>
                        <div class="px-6 py-5 hover:bg-gray-50/50 transition-colors group">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-sm font-medium text-gray-900 mb-1 <?= $row['is_done'] ? 'line-through text-gray-400' : '' ?>"><?= htmlspecialchars($row['title']) ?></h3>
                                    <div class="flex items-center gap-3 text-xs text-gray-500">
                                        <span class="flex items-center gap-1"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg><?= htmlspecialchars($row['deadline']) ?></span>
                                        <?php if($isOverdue): ?><span class="text-red-500 font-medium">Quá hạn</span><?php endif; ?>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <?php if($row['is_done']): ?><span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-gray-100 text-gray-600">Hoàn thành</span>
                                    <?php elseif($isOverdue): ?><span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-red-50 text-red-600">Quá hạn</span>
                                    <?php else: ?><span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-amber-50 text-amber-600">Chưa làm</span><?php endif; ?>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 mt-4 pt-3 border-t border-gray-50 opacity-0 group-hover:opacity-100 transition-opacity">
                                <?php if(!$row['is_done']): ?><a href="?done=<?= $row['id'] ?>&sort=<?= $sort ?>&keyword=<?= urlencode($keyword) ?>" onclick="return confirm('Bạn có chắc?')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>Hoàn thành</a><?php endif; ?>
                                <a href="?edit=<?= $row['id'] ?>&sort=<?= $sort ?>&keyword=<?= urlencode($keyword) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition-colors"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>Sửa</a>
                                <a href="?delete=<?= $row['id'] ?>&sort=<?= $sort ?>&keyword=<?= urlencode($keyword) ?>" onclick="return confirm('Xóa?')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>Xóa</a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="px-6 py-16 text-center">
                        <div class="w-12 h-12 bg-gray-50 rounded-2xl flex items-center justify-center mx-auto mb-4"><svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg></div>
                        <p class="text-sm text-gray-500">Chưa có công việc nào</p>
                    </div>
                <?php endif; ?>
                </div>

                <div id="tabContentTx" class="hidden">
                <?php if($recentTx->num_rows > 0): ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                                <tr><th class="px-6 py-3 font-medium">Ngày</th><th class="px-6 py-3 font-medium">Loại</th><th class="px-6 py-3 font-medium">Mô tả</th><th class="px-6 py-3 font-medium text-right">Số tiền</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php while($tx = $recentTx->fetch_assoc()):
                                    $isIncome = in_array($tx['type'], ['income','transfer_in']);
                                    $typeLabel = match($tx['type']) {'income'=>'Thu nhập','expense'=>'Chi tiêu','transfer_out'=>'Chuyển đi','transfer_in'=>'Nhận về',default=>$tx['type']};
                                ?>
                                <tr class="hover:bg-gray-50/50 transition-colors">
                                    <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($tx['transaction_date']) ?></td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium uppercase tracking-wider <?= $isIncome ? 'bg-green-50 text-green-600' : 'bg-gray-100 text-gray-600' ?>"><?= $typeLabel ?></span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($tx['description'] ?: '-') ?></td>
                                    <td class="px-6 py-4 text-right font-semibold <?= $isIncome ? 'text-green-600' : 'text-gray-900' ?>"><?= ($isIncome?'+':'-').number_format($tx['amount'],0,',','.') ?> đ</td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="px-6 py-16 text-center">
                        <div class="w-12 h-12 bg-gray-50 rounded-2xl flex items-center justify-center mx-auto mb-4"><svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg></div>
                        <p class="text-sm text-gray-500">Chưa có giao dịch nào</p>
                    </div>
                <?php endif; ?>
                </div>

                <script>
                function switchTab(tab) {
                    const t = document.getElementById('tabContentTodo');
                    const x = document.getElementById('tabContentTx');
                    const bt = document.getElementById('tabBtnTodo');
                    const bx = document.getElementById('tabBtnTx');
                    const c = document.getElementById('tabCount');
                    if(tab==='todo'){ t.classList.remove('hidden'); x.classList.add('hidden'); bt.classList.add('bg-white','text-gray-900','shadow-sm'); bt.classList.remove('text-gray-500'); bx.classList.remove('bg-white','text-gray-900','shadow-sm'); bx.classList.add('text-gray-500'); c.textContent='<?= $todos->num_rows ?> công việc'; }
                    else { t.classList.add('hidden'); x.classList.remove('hidden'); bx.classList.add('bg-white','text-gray-900','shadow-sm'); bx.classList.remove('text-gray-500'); bt.classList.remove('bg-white','text-gray-900','shadow-sm'); bt.classList.add('text-gray-500'); c.textContent='<?= $recentTx->num_rows ?> giao dịch'; }
                }
                </script>
            </div>
        </div>
    </div>
</main>

</body>
</html>

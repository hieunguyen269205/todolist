<?php
session_start();
include("conn.php");

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];
$error = "";
$msg = "";

/* ===== ADD TRANSACTION ===== */
if (isset($_POST["add_tx"])) {
    $type = $_POST['type'];
    $amount = floatval($_POST['amount']);
    $description = $_POST['description'] ?? '';
    $tx_date = $_POST['tx_date'];
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;

    if ($amount <= 0) {
        $error = "Số tiền phải lớn hơn 0";
    } elseif (!in_array($type, ['income','expense'])) {
        $error = "Loại giao dịch không hợp lệ";
    } else {
        $sql = "INSERT INTO transactions (user_id, type, amount, description, category_id, transaction_date) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isdsis", $user_id, $type, $amount, $description, $category_id, $tx_date);
        $stmt->execute();

        // Recache balance
        $balStmt = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN type IN ('income','transfer_in') THEN amount ELSE 0 END),0) - COALESCE(SUM(CASE WHEN type IN ('expense','transfer_out') THEN amount ELSE 0 END),0) as balance FROM transactions WHERE user_id = ?");
        $balStmt->bind_param("i", $user_id);
        $balStmt->execute();
        $newBal = (float)$balStmt->get_result()->fetch_assoc()['balance'];
        $up = $conn->prepare("UPDATE user SET balance = ? WHERE id = ?");
        $up->bind_param("di", $newBal, $user_id);
        $up->execute();

        header("Location: dashboard.php");
        exit;
    }
}

/* ===== DELETE TRANSACTION ===== */
if (isset($_POST["delete_tx"])) {
    $tx_id = intval($_POST["delete_tx"]);
    $stmt = $conn->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ? AND type IN ('income','expense')");
    $stmt->bind_param("ii", $tx_id, $user_id);
    $stmt->execute();
    header("Location: dashboard.php");
    exit;
}

/* ===== UPDATE TRANSACTION ===== */
if (isset($_POST["update_tx"])) {
    $tx_id = intval($_POST["tx_id"]);
    $type = $_POST['type'];
    $amount = floatval($_POST['amount']);
    $description = $_POST['description'] ?? '';
    $tx_date = $_POST['tx_date'];
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;

    if ($amount <= 0) {
        $error = "Số tiền phải lớn hơn 0";
    } elseif (!in_array($type, ['income','expense'])) {
        $error = "Loại giao dịch không hợp lệ";
    } else {
        $stmt = $conn->prepare("UPDATE transactions SET type=?, amount=?, description=?, category_id=?, transaction_date=? WHERE id=? AND user_id=? AND type IN ('income','expense')");
        $stmt->bind_param("sdsisii", $type, $amount, $description, $category_id, $tx_date, $tx_id, $user_id);
        $stmt->execute();
        header("Location: dashboard.php");
        exit;
    }
}

/* ===== ADD CATEGORY ===== */
if (isset($_POST["add_cat"])) {
    $cat_name = trim($_POST['cat_name']);
    $cat_type = $_POST['cat_type'];
    if ($cat_name) {
        $stmt = $conn->prepare("INSERT INTO categories (user_id, name, type) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $cat_name, $cat_type);
        $stmt->execute();
        header("Location: dashboard.php");
        exit;
    }
}

/* ===== DELETE CATEGORY ===== */
if (isset($_POST["delete_cat"])) {
    $cat_id = intval($_POST["delete_cat"]);
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cat_id, $user_id);
    $stmt->execute();
    header("Location: dashboard.php");
    exit;
}

/* ===== STATS ===== */
$balStmt = $conn->prepare("SELECT balance FROM user WHERE id = ?");
$balStmt->bind_param("i", $user_id);
$balStmt->execute();
$balance = (float)$balStmt->get_result()->fetch_assoc()['balance'];

$inStmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM transactions WHERE user_id=? AND type='income' AND MONTH(transaction_date)=MONTH(CURRENT_DATE()) AND YEAR(transaction_date)=YEAR(CURRENT_DATE())");
$inStmt->bind_param("i", $user_id);
$inStmt->execute();
$monthIncome = (float)$inStmt->get_result()->fetch_assoc()['total'];

$exStmt = $conn->prepare("SELECT COALESCE(SUM(amount),0) as total FROM transactions WHERE user_id=? AND type='expense' AND MONTH(transaction_date)=MONTH(CURRENT_DATE()) AND YEAR(transaction_date)=YEAR(CURRENT_DATE())");
$exStmt->bind_param("i", $user_id);
$exStmt->execute();
$monthExpense = (float)$exStmt->get_result()->fetch_assoc()['total'];

$txCountStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM transactions WHERE user_id = ?");
$txCountStmt->bind_param("i", $user_id);
$txCountStmt->execute();
$txCount = (int)$txCountStmt->get_result()->fetch_assoc()['cnt'];

/* ===== CATEGORIES ===== */
$catStmt = $conn->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY type, name");
$catStmt->bind_param("i", $user_id);
$catStmt->execute();
$catResult = $catStmt->get_result();
$categories = [];
$incomeCats = [];
$expenseCats = [];
while ($c = $catResult->fetch_assoc()) {
    $categories[] = $c;
    if ($c['type'] == 'income') $incomeCats[] = $c;
    else $expenseCats[] = $c;
}

/* ===== TRANSACTION LIST ===== */
$txStmt = $conn->prepare("SELECT t.*, c.name as category_name FROM transactions t LEFT JOIN categories c ON t.category_id = c.id WHERE t.user_id = ? ORDER BY t.transaction_date DESC, t.created_at DESC");
$txStmt->bind_param("i", $user_id);
$txStmt->execute();
$txResult = $txStmt->get_result();

/* ===== MONTHLY CHART DATA ===== */
$chartStmt = $conn->prepare("SELECT DATE_FORMAT(transaction_date, '%Y-%m') as month, type, SUM(amount) as total FROM transactions WHERE user_id = ? GROUP BY month, type ORDER BY month ASC");
$chartStmt->bind_param("i", $user_id);
$chartStmt->execute();
$chartResult = $chartStmt->get_result();

$monthly_income = [];
$monthly_expense = [];
$all_months = [];
while ($row = $chartResult->fetch_assoc()) {
    $m = $row['month'];
    if (!in_array($m, $all_months)) $all_months[] = $m;
    if ($row['type'] == 'income' || $row['type'] == 'transfer_in') {
        $monthly_income[$m] = ($monthly_income[$m] ?? 0) + floatval($row['total']);
    } else {
        $monthly_expense[$m] = ($monthly_expense[$m] ?? 0) + floatval($row['total']);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>E Wallet - Quản lý tài chính</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <a href="dashboard.php" class="px-4 py-2 text-sm font-medium text-gray-900 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">Chi tiêu</a>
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
                <h1 class="text-2xl font-semibold text-gray-900 tracking-tight">Quản lý tài chính</h1>
                <p class="mt-1 text-sm text-gray-500">Theo dõi thu nhập, chi tiêu và danh mục</p>
            </div>
        </div>

        <?php if ($error): ?>
        <div class="mb-6 text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-4 py-3"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($msg): ?>
        <div class="mb-6 text-sm text-green-700 bg-green-50 border border-green-100 rounded-xl px-4 py-3"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Số dư</div>
                <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= number_format($balance,0,',','.') ?> <span class="text-sm font-normal text-gray-500">VND</span></div>
            </div>
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Thu nhập tháng</div>
                <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= number_format($monthIncome,0,',','.') ?> <span class="text-sm font-normal text-gray-500">VND</span></div>
            </div>
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Chi tiêu tháng</div>
                <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= number_format($monthExpense,0,',','.') ?> <span class="text-sm font-normal text-gray-500">VND</span></div>
            </div>
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Tổng giao dịch</div>
                <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= $txCount ?></div>
            </div>
        </div>

        <!-- Forms + Chart -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-10">
            <!-- Add Transaction -->
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Thêm giao dịch</h2>
                <form method="post" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Loại</label>
                            <select name="type" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                                <option value="income">Thu nhập</option>
                                <option value="expense">Chi tiêu</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Số tiền</label>
                            <input type="number" name="amount" min="1" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Ngày</label>
                        <input type="date" name="tx_date" required value="<?= date('Y-m-d') ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Danh mục</label>
                        <select name="category_id" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                            <option value="">-- Chọn danh mục --</option>
                            <?php if (!empty($incomeCats)): ?>
                            <optgroup label="Thu nhập">
                                <?php foreach ($incomeCats as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                            <?php if (!empty($expenseCats)): ?>
                            <optgroup label="Chi tiêu">
                                <?php foreach ($expenseCats as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Mô tả</label>
                        <input type="text" name="description" placeholder="Mô tả giao dịch..." class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    </div>
                    <button type="submit" name="add_tx" class="w-full px-4 py-2.5 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">Lưu giao dịch</button>
                </form>
            </div>

            <!-- Categories -->
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Danh mục</h2>
                <form method="post" class="flex gap-2 mb-4">
                    <input type="text" name="cat_name" placeholder="Tên danh mục..." required class="flex-1 px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    <select name="cat_type" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                        <option value="expense">Chi</option>
                        <option value="income">Thu</option>
                    </select>
                    <button type="submit" name="add_cat" class="px-3 py-2 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </button>
                </form>
                <div class="space-y-2 max-h-64 overflow-y-auto">
                    <?php foreach ($categories as $c): ?>
                    <div class="flex items-center justify-between px-3 py-2 bg-gray-50 rounded-xl">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium uppercase tracking-wider <?= $c['type']=='income' ? 'bg-gray-200 text-gray-700' : 'bg-gray-100 text-gray-500' ?>"><?= $c['type']=='income'?'Thu':'Chi' ?></span>
                            <span class="text-sm text-gray-700"><?= htmlspecialchars($c['name']) ?></span>
                        </div>
                        <form method="post" class="inline">
                            <input type="hidden" name="delete_cat" value="<?= $c['id'] ?>">
                            <button type="submit" onclick="return confirm('Xóa danh mục này?')" class="text-xs text-gray-400 hover:text-red-600 transition-colors">Xóa</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($categories)): ?>
                    <p class="text-sm text-gray-400 text-center py-4">Chưa có danh mục</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Chart -->
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Tỷ lệ thu chi tháng</h2>
                <div class="w-full" style="height: 220px;">
                    <canvas id="financeChart"></canvas>
                </div>
                <div class="mt-4 flex items-center justify-center gap-4 text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-gray-900"></span>
                        <span class="text-gray-600">Thu <?= number_format($monthIncome,0,',','.') ?> đ</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-gray-300"></span>
                        <span class="text-gray-600">Chi <?= number_format($monthExpense,0,',','.') ?> đ</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaction History -->
        <div class="bg-white border border-gray-100 rounded-2xl shadow-[0_2px_8px_rgba(0,0,0,0.04)] overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-50 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900">Lịch sử giao dịch</h2>
            </div>
            <?php if ($txResult->num_rows == 0): ?>
            <div class="px-6 py-16 text-center">
                <p class="text-sm text-gray-500">Chưa có giao dịch nào</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-3 font-medium">Ngày</th>
                            <th class="px-6 py-3 font-medium">Loại</th>
                            <th class="px-6 py-3 font-medium">Danh mục</th>
                            <th class="px-6 py-3 font-medium">Mô tả</th>
                            <th class="px-6 py-3 font-medium text-right">Số tiền</th>
                            <th class="px-6 py-3 font-medium text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php while ($tx = $txResult->fetch_assoc()):
                            $isEditable = in_array($tx['type'], ['income','expense']);
                            $isIncome = in_array($tx['type'], ['income','transfer_in']);
                            $typeLabel = match($tx['type']) {'income'=>'Thu nhập','expense'=>'Chi tiêu','transfer_out'=>'Chuyển đi','transfer_in'=>'Nhận về',default=>$tx['type']};
                        ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <form method="post" class="contents">
                                <input type="hidden" name="tx_id" value="<?= $tx['id'] ?>">
                                <td class="px-6 py-4">
                                    <?php if ($isEditable): ?>
                                    <input type="date" name="tx_date" value="<?= $tx['transaction_date'] ?>" required class="px-2 py-1 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                                    <?php else: ?>
                                    <span class="text-gray-600"><?= htmlspecialchars($tx['transaction_date']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($isEditable): ?>
                                    <select name="type" class="px-2 py-1 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                                        <option value="income" <?= $tx['type']=='income'?'selected':'' ?>>Thu nhập</option>
                                        <option value="expense" <?= $tx['type']=='expense'?'selected':'' ?>>Chi tiêu</option>
                                    </select>
                                    <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium uppercase tracking-wider <?= $isIncome ? 'bg-green-50 text-green-600' : 'bg-gray-100 text-gray-600' ?>"><?= $typeLabel ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($isEditable): ?>
                                    <select name="category_id" class="px-2 py-1 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                                        <option value="">--</option>
                                        <?php foreach ($categories as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= $tx['category_id']==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php else: ?>
                                    <span class="text-gray-500"><?= htmlspecialchars($tx['category_name'] ?: '-') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($isEditable): ?>
                                    <input type="text" name="description" value="<?= htmlspecialchars($tx['description'] ?? '') ?>" class="w-full px-2 py-1 bg-gray-50 border border-gray-200 rounded-lg text-xs placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                                    <?php else: ?>
                                    <span class="text-gray-600"><?= htmlspecialchars($tx['description'] ?: '-') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-right font-semibold <?= $isIncome ? 'text-green-600' : 'text-gray-900' ?>">
                                    <?php if ($isEditable): ?>
                                    <input type="number" name="amount" value="<?= $tx['amount'] ?>" min="1" required class="w-24 px-2 py-1 bg-gray-50 border border-gray-200 rounded-lg text-xs text-right focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                                    <?php else: ?>
                                    <?= ($isIncome?'+':'-').number_format($tx['amount'],0,',','.') ?> đ
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <?php if ($isEditable): ?>
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="submit" name="update_tx" class="px-2.5 py-1.5 text-xs font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">Sửa</button>
                                        <button type="submit" name="delete_tx" value="<?= $tx['id'] ?>" onclick="return confirm('Xóa giao dịch này?')" class="px-2.5 py-1.5 text-xs font-medium text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors">Xóa</button>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                </td>
                            </form>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </main>

<script>
const ctx = document.getElementById('financeChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Thu nhập', 'Chi tiêu'],
        datasets: [{
            data: [<?= json_encode($monthIncome) ?>, <?= json_encode($monthExpense) ?>],
            backgroundColor: ['rgba(31, 41, 55, 0.9)', 'rgba(209, 213, 219, 0.6)'],
            borderColor: ['rgba(31, 41, 55, 1)', 'rgba(209, 213, 219, 1)'],
            borderWidth: 1,
            hoverOffset: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const val = Number(context.raw).toLocaleString() + ' đ';
                        const total = context.dataset.data.reduce((a,b)=>a+b,0);
                        const pct = total > 0 ? Math.round((context.raw/total)*100) : 0;
                        return context.label + ': ' + val + ' (' + pct + '%)';
                    }
                }
            }
        }
    }
});
</script>
</body>
</html>

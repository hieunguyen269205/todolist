<?php
session_start();
include("conn.php");
include("check_admin.php");

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"];
$error = "";
$msg = "";

/* ===== DELETE USER ===== */
if (isset($_POST["delete_user"])) {
    $del_id = intval($_POST["delete_user"]);
    if ($del_id === $user_id) {
        $error = "Không thể xóa chính bạn.";
    } else {
        $stmt = $conn->prepare("DELETE FROM user WHERE id = ? AND role != 'admin'");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            $msg = "Đã xóa ngườii dùng.";
        } else {
            $error = "Không thể xóa admin hoặc ngườii dùng không tồn tại.";
        }
    }
}

/* ===== UPDATE ROLE ===== */
if (isset($_POST["update_role"])) {
    $upd_id = intval($_POST["update_role"]);
    $new_role = $_POST["new_role"];
    if (in_array($new_role, ['admin','client'])) {
        $stmt = $conn->prepare("UPDATE user SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $new_role, $upd_id);
        $stmt->execute();
        $msg = "Cập nhật vai trò thành công.";
    }
}

/* ===== STATS ===== */
$totalUsers = (int)$conn->query("SELECT COUNT(*) as c FROM user")->fetch_assoc()['c'];
$totalBalance = (float)$conn->query("SELECT COALESCE(SUM(balance),0) as c FROM user")->fetch_assoc()['c'];

$monthIncome = (float)$conn->query("SELECT COALESCE(SUM(amount),0) as c FROM transactions WHERE type='income' AND MONTH(transaction_date)=MONTH(CURDATE()) AND YEAR(transaction_date)=YEAR(CURDATE())")->fetch_assoc()['c'];
$monthExpense = (float)$conn->query("SELECT COALESCE(SUM(amount),0) as c FROM transactions WHERE type='expense' AND MONTH(transaction_date)=MONTH(CURDATE()) AND YEAR(transaction_date)=YEAR(CURDATE())")->fetch_assoc()['c'];
$monthTransfer = (float)$conn->query("SELECT COALESCE(SUM(amount),0) as c FROM transactions WHERE type IN ('transfer_out','transfer_in') AND MONTH(transaction_date)=MONTH(CURDATE()) AND YEAR(transaction_date)=YEAR(CURDATE())")->fetch_assoc()['c'];

/* ===== USERS LIST ===== */
$uStmt = $conn->prepare("SELECT u.id, u.username, u.user_code, u.role, u.balance, (SELECT COUNT(*) FROM transactions WHERE user_id = u.id) as tx_count FROM user u ORDER BY u.id");
$uStmt->execute();
$users = $uStmt->get_result();

/* ===== TRANSACTIONS FILTER ===== */
$tx_search = isset($_GET['tx_search']) ? trim($_GET['tx_search']) : '';
$tx_filter = isset($_GET['tx_filter']) ? $_GET['tx_filter'] : 'all';

$where_clauses = ["1=1"];
$params = [];
$types = "";

// Date filter
switch ($tx_filter) {
    case 'week':
        $where_clauses[] = "t.transaction_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        break;
    case 'month':
        $where_clauses[] = "MONTH(t.transaction_date) = MONTH(CURDATE()) AND YEAR(t.transaction_date) = YEAR(CURDATE())";
        break;
    case 'year':
        $where_clauses[] = "YEAR(t.transaction_date) = YEAR(CURDATE())";
        break;
    default: // all
        break;
}

// Search
$search_clause = "";
if ($tx_search !== '') {
    $search_clause = " AND (u.username LIKE ? OR t.description LIKE ? OR u.user_code LIKE ? OR t.type LIKE ? OR c.name LIKE ?)";
    $like = "%$tx_search%";
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
    $types .= "sssss";
}

$where_sql = implode(" AND ", $where_clauses);
$count_sql = "SELECT COUNT(*) as c FROM transactions t LEFT JOIN user u ON t.user_id = u.id LEFT JOIN categories c ON t.category_id = c.id WHERE $where_sql $search_clause";
$data_sql = "SELECT t.*, u.username as uname, c.name as cat_name FROM transactions t LEFT JOIN user u ON t.user_id = u.id LEFT JOIN categories c ON t.category_id = c.id WHERE $where_sql $search_clause ORDER BY t.transaction_date DESC, t.created_at DESC";

$countStmt = $conn->prepare($count_sql);
if (!empty($params)) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$tx_total_count = (int)$countStmt->get_result()->fetch_assoc()['c'];

$tStmt = $conn->prepare($data_sql);
if (!empty($params)) $tStmt->bind_param($types, ...$params);
$tStmt->execute();
$transactions = $tStmt->get_result();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>E Wallet - Quản trị</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-white text-gray-800 font-sans antialiased">

    <!-- Navigation -->
    <nav class="border-b border-gray-100">
        <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-gray-900 rounded-lg flex items-center justify-center text-white text-sm font-bold tracking-wider">E</div>
                <div>
                    <span class="text-lg font-semibold tracking-tight text-gray-900">E Wallet</span>
                    <span class="ml-2 text-[10px] font-medium uppercase tracking-wider text-gray-400 border border-gray-200 px-1.5 py-0.5 rounded">Admin</span>
                </div>
            </div>
            <div class="flex items-center gap-6">
                <div class="hidden md:flex items-center gap-1 text-sm text-gray-500">
                    <span class="w-2 h-2 rounded-full bg-gray-300"></span>
                    <span class="ml-2">Xin chào,</span>
                    <span class="font-medium text-gray-900"><?= htmlspecialchars($username) ?></span>
                </div>
                <div class="flex items-center gap-1">
                    <a href="admin_dashboard.php" class="px-4 py-2 text-sm font-medium text-gray-900 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">Quản trị</a>
                    <a href="index.php" class="px-4 py-2 text-sm font-medium text-gray-500 hover:text-gray-900 hover:bg-gray-50 rounded-lg transition-colors">Client</a>
                </div>
                <a href="login.php" class="ml-2 px-4 py-2 text-sm font-medium text-gray-500 border border-gray-200 rounded-lg hover:border-gray-300 hover:text-gray-900 transition-colors">Đăng xuất</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="max-w-6xl mx-auto px-6 py-10">

        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900 tracking-tight">Bảng điều khiển quản trị</h1>
                <p class="mt-1 text-sm text-gray-500">Quản lý người dùng và dòng tiền hệ thống</p>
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
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Ngườii dùng</div>
                <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= number_format($totalUsers,0,',','.') ?></div>
            </div>
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Tổng số dư hệ thống</div>
                <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= number_format($totalBalance,0,',','.') ?> <span class="text-sm font-normal text-gray-500">VND</span></div>
            </div>
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Thu nhập tháng (hệ thống)</div>
                <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= number_format($monthIncome,0,',','.') ?> <span class="text-sm font-normal text-gray-500">VND</span></div>
            </div>
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">Chi tiêu tháng (hệ thống)</div>
                <div class="text-2xl font-semibold text-gray-900 tracking-tight"><?= number_format($monthExpense,0,',','.') ?> <span class="text-sm font-normal text-gray-500">VND</span></div>
            </div>
        </div>

        <!-- Charts + Transfer Volume -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-10">
            <div class="lg:col-span-2 bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Dòng tiền tháng này</h2>
                <div class="w-full" style="height: 260px;">
                    <canvas id="adminChart"></canvas>
                </div>
                <div class="mt-4 flex items-center justify-center gap-6 text-xs">
                    <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-gray-900"></span><span class="text-gray-600">Thu <?= number_format($monthIncome,0,',','.') ?> đ</span></div>
                    <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-gray-300"></span><span class="text-gray-600">Chi <?= number_format($monthExpense,0,',','.') ?> đ</span></div>
                    <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-gray-100 border border-gray-300"></span><span class="text-gray-600">Chuyển khoản <?= number_format($monthTransfer,0,',','.') ?> đ</span></div>
                </div>
            </div>
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-[0_2px_8px_rgba(0,0,0,0.04)] flex flex-col justify-center">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Tổng quan tháng</h2>
                <div class="space-y-4">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500">Thu nhập</span>
                        <span class="font-semibold text-gray-900"><?= number_format($monthIncome,0,',','.') ?> đ</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500">Chi tiêu</span>
                        <span class="font-semibold text-gray-900"><?= number_format($monthExpense,0,',','.') ?> đ</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500">Chuyển khoản</span>
                        <span class="font-semibold text-gray-900"><?= number_format($monthTransfer,0,',','.') ?> đ</span>
                    </div>
                    <div class="pt-4 border-t border-gray-50 flex items-center justify-between text-sm">
                        <span class="text-gray-500">Chênh lệch thu chi</span>
                        <span class="font-semibold <?= ($monthIncome - $monthExpense) >= 0 ? 'text-gray-900' : 'text-red-600' ?>"><?= number_format($monthIncome - $monthExpense,0,',','.') ?> đ</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="bg-white border border-gray-100 rounded-2xl shadow-[0_2px_8px_rgba(0,0,0,0.04)] overflow-hidden mb-10">
            <div class="px-6 py-4 border-b border-gray-50 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900">Quản lý ngườii dùng</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-3 font-medium">ID</th>
                            <th class="px-6 py-3 font-medium">Tên đăng nhập</th>
                            <th class="px-6 py-3 font-medium">Mã</th>
                            <th class="px-6 py-3 font-medium">Vai trò</th>
                            <th class="px-6 py-3 font-medium text-right">Số dư</th>
                            <th class="px-6 py-3 font-medium text-right">Giao dịch</th>
                            <th class="px-6 py-3 font-medium text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php while ($u = $users->fetch_assoc()): ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4 text-gray-600"><?= $u['id'] ?></td>
                            <td class="px-6 py-4 font-medium text-gray-900"><?= htmlspecialchars($u['username']) ?></td>
                            <td class="px-6 py-4 font-mono text-xs text-gray-500"><?= htmlspecialchars($u['user_code']) ?></td>
                            <td class="px-6 py-4">
                                <?php if ($u['id'] == $user_id): ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium uppercase tracking-wider bg-gray-900 text-white"><?= $u['role'] ?></span>
                                <?php else: ?>
                                <form method="post" class="inline-flex items-center gap-2">
                                    <input type="hidden" name="update_role" value="<?= $u['id'] ?>">
                                    <select name="new_role" onchange="this.form.submit()" class="px-2 py-1 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all cursor-pointer">
                                        <option value="client" <?= $u['role']=='client'?'selected':'' ?>>Client</option>
                                        <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Admin</option>
                                    </select>
                                </form>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right font-medium text-gray-900"><?= number_format((float)$u['balance'],0,',','.') ?> đ</td>
                            <td class="px-6 py-4 text-right text-gray-600"><?= (int)$u['tx_count'] ?></td>
                            <td class="px-6 py-4 text-right">
                                <?php if ($u['id'] != $user_id): ?>
                                <form method="post" class="inline" onsubmit="return confirm('Xóa ngườii dùng này? Toàn bộ dữ liệu liên quan sẽ bị xóa.');">
                                    <input type="hidden" name="delete_user" value="<?= $u['id'] ?>">
                                    <button type="submit" class="px-2.5 py-1.5 text-xs font-medium text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors">Xóa</button>
                                </form>
                                <?php else: ?>
                                <span class="text-xs text-gray-400">Bạn</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="bg-white border border-gray-100 rounded-2xl shadow-[0_2px_8px_rgba(0,0,0,0.04)] overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <h2 class="text-lg font-semibold text-gray-900">Giao dịch (toàn hệ thống)</h2>
                <form method="get" class="flex flex-col sm:flex-row gap-3">
                    <input type="text" name="tx_search" placeholder="Tìm kiếm..." value="<?= htmlspecialchars($tx_search) ?>" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all">
                    <select name="tx_filter" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-200 focus:border-gray-400 transition-all cursor-pointer">
                        <option value="all" <?= $tx_filter=='all'?'selected':'' ?>>Tất cả thờii gian</option>
                        <option value="week" <?= $tx_filter=='week'?'selected':'' ?>>7 ngày qua</option>
                        <option value="month" <?= $tx_filter=='month'?'selected':'' ?>>Tháng này</option>
                        <option value="year" <?= $tx_filter=='year'?'selected':'' ?>>Năm nay</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-xl hover:bg-gray-800 transition-colors">Lọc</button>
                    <?php if($tx_search || $tx_filter != 'all'): ?>
                    <a href="admin_dashboard.php" class="px-4 py-2 border border-gray-200 text-gray-600 text-sm font-medium rounded-xl hover:border-gray-300 hover:text-gray-900 transition-colors text-center">Đặt lại</a>
                    <?php endif; ?>
                    <a href="export_transactions.php?tx_search=<?= urlencode($tx_search) ?>&tx_filter=<?= urlencode($tx_filter) ?>" class="px-4 py-2 border border-gray-200 text-gray-700 text-sm font-medium rounded-xl hover:border-gray-300 hover:bg-gray-50 transition-colors text-center inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Xuất Excel
                    </a>
                </form>
            </div>

            <div class="px-6 py-3 bg-gray-50 border-b border-gray-50 text-xs text-gray-500">
                Tìm thấy <span class="font-semibold text-gray-900"><?= number_format($tx_total_count,0,',','.') ?></span> giao dịch
            </div>

            <?php if ($transactions->num_rows == 0): ?>
            <div class="px-6 py-16 text-center">
                <p class="text-sm text-gray-500">Không tìm thấy giao dịch nào</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-3 font-medium">ID</th>
                            <th class="px-6 py-3 font-medium">Ngườii dùng</th>
                            <th class="px-6 py-3 font-medium">Loại</th>
                            <th class="px-6 py-3 font-medium">Danh mục</th>
                            <th class="px-6 py-3 font-medium">Mô tả</th>
                            <th class="px-6 py-3 font-medium">Ngày</th>
                            <th class="px-6 py-3 font-medium text-right">Số tiền</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php while ($tx = $transactions->fetch_assoc()):
                            $isIncome = in_array($tx['type'], ['income','transfer_in']);
                            $typeLabel = match($tx['type']) {'income'=>'Thu nhập','expense'=>'Chi tiêu','transfer_out'=>'Chuyển đi','transfer_in'=>'Nhận về',default=>$tx['type']};
                        ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4 text-gray-500">#<?= $tx['id'] ?></td>
                            <td class="px-6 py-4 font-medium text-gray-900"><?= htmlspecialchars($tx['uname'] ?: '-') ?></td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium uppercase tracking-wider <?= $isIncome ? 'bg-green-50 text-green-600' : 'bg-gray-100 text-gray-600' ?>"><?= $typeLabel ?></span>
                            </td>
                            <td class="px-6 py-4 text-gray-500"><?= htmlspecialchars($tx['cat_name'] ?: '-') ?></td>
                            <td class="px-6 py-4 text-gray-600 max-w-xs truncate"><?= htmlspecialchars($tx['description'] ?: '-') ?></td>
                            <td class="px-6 py-4 text-gray-500"><?= htmlspecialchars($tx['transaction_date']) ?></td>
                            <td class="px-6 py-4 text-right font-semibold <?= $isIncome ? 'text-green-600' : 'text-gray-900' ?>"><?= ($isIncome?'+':'-').number_format($tx['amount'],0,',','.') ?> đ</td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </main>

<script>
const ctx = document.getElementById('adminChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Thu nhập', 'Chi tiêu', 'Chuyển khoản'],
        datasets: [{
            data: [<?= json_encode($monthIncome) ?>, <?= json_encode($monthExpense) ?>, <?= json_encode($monthTransfer) ?>],
            backgroundColor: ['rgba(31, 41, 55, 0.9)', 'rgba(156, 163, 175, 0.6)', 'rgba(229, 231, 235, 0.5)'],
            borderColor: ['rgba(31, 41, 55, 1)', 'rgba(156, 163, 175, 1)', 'rgba(209, 213, 219, 1)'],
            borderWidth: 1,
            hoverOffset: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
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

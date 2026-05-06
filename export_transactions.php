<?php
error_reporting(0);
ini_set('display_errors', '0');

session_start();
include("conn.php");
include("check_admin.php");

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
}

$search_clause = "";
if ($tx_search !== '') {
    $search_clause = " AND (u.username LIKE ? OR t.description LIKE ? OR u.user_code LIKE ? OR t.type LIKE ? OR c.name LIKE ?)";
    $like = "%$tx_search%";
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
    $types .= "sssss";
}

$where_sql = implode(" AND ", $where_clauses);
$data_sql = "SELECT t.id, u.username as uname, u.user_code, t.type, t.amount, t.description, c.name as cat_name, t.transaction_date, t.created_at FROM transactions t LEFT JOIN user u ON t.user_id = u.id LEFT JOIN categories c ON t.category_id = c.id WHERE $where_sql $search_clause ORDER BY t.transaction_date DESC, t.created_at DESC";

$tStmt = $conn->prepare($data_sql);
if (!empty($params)) $tStmt->bind_param($types, ...$params);
$tStmt->execute();
$result = $tStmt->get_result();

$filename = 'transactions_' . date('Ymd_His') . '.csv';

// Clear any output buffer
if (ob_get_level()) ob_end_clean();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
// UTF-8 BOM for Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// PHP 8.1+ requires 5th param $escape
fputcsv($output, ['ID', 'Username', 'User Code', 'Type', 'Amount (VND)', 'Description', 'Category', 'Transaction Date', 'Created At'], ',', '"', chr(0));

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['id'],
        $row['uname'] ?: '',
        $row['user_code'] ?: '',
        $row['type'],
        $row['amount'],
        $row['description'] ?: '',
        $row['cat_name'] ?: '',
        $row['transaction_date'],
        $row['created_at']
    ], ',', '"', chr(0));
}

fclose($output);
exit;
?>

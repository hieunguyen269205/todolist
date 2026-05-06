<?php
session_start();
include("conn.php");
header('Content-Type: application/json');

if(!isset($_SESSION["user_id"])){
    echo json_encode(['success'=>false, 'message'=>'Vui lòng đăng nhập']);
    exit;
}

$user_id = $_SESSION["user_id"];

// Lấy PIN
$uStmt = $conn->prepare("SELECT pin, balance FROM user WHERE id = ?");
$uStmt->bind_param("i", $user_id);
$uStmt->execute();
$uInfo = $uStmt->get_result()->fetch_assoc();
$user_pin = $uInfo['pin'] ?? '0000';

$to_code = $_POST['to_code'] ?? '';
$amount = (float)($_POST['transfer_amount'] ?? 0);
$pin_input = $_POST['transfer_pin'] ?? '';

// Xác thực receiver
$rStmt = $conn->prepare("SELECT id, username FROM user WHERE user_code = ? AND id != ?");
$rStmt->bind_param("si", $to_code, $user_id);
$rStmt->execute();
$receiver = $rStmt->get_result()->fetch_assoc();

if(!$receiver){
    echo json_encode(['success'=>false, 'message'=>'Không tìm thấy ngườii nhận.']);
    exit;
}
if($pin_input !== $user_pin){
    echo json_encode(['success'=>false, 'message'=>'Mã PIN không chính xác.']);
    exit;
}
if($amount <= 0){
    echo json_encode(['success'=>false, 'message'=>'Số tiền phải lớn hơn 0.']);
    exit;
}

// Tính số dư real-time của ngườii gửi
$balStmt = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN type IN ('income','transfer_in') THEN amount ELSE 0 END),0) - COALESCE(SUM(CASE WHEN type IN ('expense','transfer_out') THEN amount ELSE 0 END),0) as balance FROM transactions WHERE user_id = ?");
$balStmt->bind_param("i", $user_id);
$balStmt->execute();
$senderBalance = (float)$balStmt->get_result()->fetch_assoc()['balance'];

if($amount > $senderBalance){
    echo json_encode(['success'=>false, 'message'=>'Số dư không đủ.']);
    exit;
}

$conn->begin_transaction();
try {
    $today = date('Y-m-d');

    // 1. Ghi transfer_out cho ngườii gửi
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, description, category_id, transaction_date, related_user_id, related_code) VALUES (?, 'transfer_out', ?, ?, NULL, ?, ?, ?)");
    $desc = "Chuyển tiền tới " . $receiver['username'] . " (" . $to_code . ")";
    $stmt->bind_param("idssis", $user_id, $amount, $desc, $today, $receiver['id'], $to_code);
    $stmt->execute();

    // 2. Ghi transfer_in cho ngườii nhận
    $stmt2 = $conn->prepare("INSERT INTO transactions (user_id, type, amount, description, category_id, transaction_date, related_user_id, related_code) VALUES (?, 'transfer_in', ?, ?, NULL, ?, ?, ?)");
    $desc2 = "Nhận tiền từ " . $_SESSION['username'];
    $stmt2->bind_param("idssis", $receiver['id'], $amount, $desc2, $today, $user_id, $to_code);
    $stmt2->execute();

    // 3. Cập nhật balance cache
    $newSenderBal = $senderBalance - $amount;
    $up1 = $conn->prepare("UPDATE user SET balance = ? WHERE id = ?");
    $up1->bind_param("di", $newSenderBal, $user_id);
    $up1->execute();

    // Tính balance ngườii nhận
    $balStmt->bind_param("i", $receiver['id']);
    $balStmt->execute();
    $recvBal = (float)$balStmt->get_result()->fetch_assoc()['balance'];
    $newRecvBal = $recvBal + $amount;
    $up2 = $conn->prepare("UPDATE user SET balance = ? WHERE id = ?");
    $up2->bind_param("di", $newRecvBal, $receiver['id']);
    $up2->execute();

    $conn->commit();

    $redirect = 'transfer_result.php?' . http_build_query([
        'status' => 'success',
        'amount' => $amount,
        'receiver' => $receiver['username'],
        'code' => $to_code
    ]);
    echo json_encode(['success'=>true, 'redirect_url'=>$redirect]);
    exit;
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success'=>false, 'message'=>'Giao dịch thất bại, vui lòng thử lại.']);
    exit;
}

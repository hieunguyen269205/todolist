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

// Thêm công việc mới
if(isset($_POST['add'])){
    $title = $_POST['title'];
    $deadline = $_POST['deadline'];

    $sql = "INSERT INTO todo(user_id, title, deadline) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $user_id, $title, $deadline);
    $stmt->execute();

    header("Location: index.php");
    exit;
}

// Xóa công việc
if(isset($_GET['delete'])){
    $delete_id = (int)$_GET['delete'];
    $sql = "DELETE FROM todo WHERE id=? AND user_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $delete_id, $user_id);
    $stmt->execute();

    header("Location: index.php");
    exit;
}

// Hoàn thành công việc
if(isset($_GET['done'])){
    $done_id = (int)$_GET['done'];
    $sql = "UPDATE todo SET is_done=1 WHERE id=? AND user_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $done_id, $user_id);
    $stmt->execute();

    header("Location: index.php");
    exit;
}

// Lấy danh sách todo
$sql = "SELECT * FROM todo WHERE user_id=? ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$todos = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Todo List</title>
<style>
    h2 { text-align: center; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
    th { background: #f2f2f2; }
    a { text-decoration: none; padding: 3px 5px; border: 1px solid #ccc; border-radius: 3px; margin-right: 3px; }
</style>
</head>
<body>

<h2>Xin Chào <?= htmlspecialchars($username) ?> </h2>
<a href="login.php">Đăng xuất</a>
<a href="index_note.php">Note</a>
<h3>Thêm công việc</h3>
<form action="" method="post">
    <input type="text" name="title" placeholder="Nhập công việc..." required>
    <input type="datetime-local" name="deadline" required>
    <button type="submit" name="add">Thêm</button>
</form>

<br>
<table>
    <thead>
        <tr>
            <th>Công việc</th>
            <th>Deadline</th>
            <th>Trạng thái</th>
            <th>Thao tác</th>
        </tr>
    </thead>
    <tbody>
    <?php while($row = $todos->fetch_assoc()): ?>
        <tr class="todo-row" data-deadline="<?= $row['deadline'] ?>">
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= htmlspecialchars($row['deadline']) ?></td>
            <td><?= $row['is_done'] ? 'Hoàn thành' : 'Chưa' ?></td>
            <td>
                <?php if(!$row['is_done']): ?>
                    <a href="?done=<?= $row['id'] ?>" onclick="return confirm('Bạn có chắc muốn hoàn thành?')">Hoàn thành</a>
                <?php endif; ?>
                <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Bạn có chắc muốn xóa?')">Xóa</a>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<script>
function updateColors() {
    const rows = document.querySelectorAll(".todo-row");
    const now = new Date();

    rows.forEach(row => {
        const deadline = new Date(row.dataset.deadline);
        const diff = deadline - now;

        if (isNaN(deadline)) return;

        if (diff <= 0) {
            row.style.backgroundColor = "rgb(255, 100, 100)"; // quá hạn
        } else if (diff < 3600 * 1000) {
            row.style.backgroundColor = "rgb(255, 180, 180)"; // dưới 1h
        } else if (diff < 24 * 3600 * 1000) {
            row.style.backgroundColor = "rgb(255, 230, 230)"; // dưới 1 ngày
        } else {
            row.style.backgroundColor = "white"; // bình thường
        }
    });
}

setInterval(updateColors, 10000);
updateColors();
</script>

</body>
</html>

 <?php
session_start();
include('conn.php');
$id=$_GET['id'];
$user_id = $_SESSION['user_id'];
$sql="SELECT * FROM note WHERE id=? AND user_id=?";
$stmt=$conn->prepare($sql);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$result=$stmt->get_result();
$row=$result->fetch_assoc();
echo"<h2>".$row['title']. "</h2>";
echo "<p>" . nl2br($row["content"]) . "</p>";
echo '<br><a href="index_note.php">Quay lại</a>';
 ?>
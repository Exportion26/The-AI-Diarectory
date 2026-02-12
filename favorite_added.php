<?php
session_start();
if (!isset($_SESSION['Username'])) {
    header("Location: login.html");
    exit;
}

$ai_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$servername   = "localhost";
$username_db  = "root";
$password_db  = "";
$dbname       = "ai";

$con = new mysqli($servername, $username_db, $password_db, $dbname);
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}
$con->set_charset("utf8mb4");

$ai_name = "";
if ($ai_id > 0) {
    $stmt = $con->prepare("SELECT name FROM aitools WHERE AI_id = ?");
    $stmt->bind_param("i", $ai_id);
    $stmt->execute();
    $stmt->bind_result($ai_name);
    $stmt->fetch();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>เพิ่มรายการโปรดสำเร็จ</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;700&display=swap" rel="stylesheet">
<style>
body {
    font-family: "Sarabun", sans-serif;
    background: #f3f4f6;
    text-align: center;
    padding-top: 100px;
}
.box {
    display: inline-block;
    background: white;
    padding: 40px 50px;
    border-radius: 20px;
    box-shadow: 0 4px 20px rgba(0,0,0,.1);
}
h2 {
    font-size: 26px;
    margin-bottom: 10px;
    color: #22c55e;
}
p {
    margin: 6px 0;
}
.button {
    display: inline-block;
    margin-top: 18px;
    padding: 10px 20px;
    border-radius: 999px;
    text-decoration: none;
    font-size: 15px;
}
.btn-primary {
    background: #6366f1;
    color: #fff;
}
.btn-secondary {
    background: #facc15;
    color: #000;
}
</style>
</head>
<body>

<div class="box">
    <h2>⭐ เพิ่มลงในรายการโปรดเรียบร้อยแล้ว!</h2>
    <?php if ($ai_name): ?>
        <p>AI: <strong><?php echo htmlspecialchars($ai_name); ?></strong></p>
    <?php endif; ?>

    <a href="detail.php?id=<?php echo $ai_id; ?>" class="button btn-primary">
        กลับไปยังหน้า AI
    </a>

    <a href="profile.php#favorites" class="button btn-secondary" style="margin-left:8px;">
        ดูรายการโปรดของฉัน
    </a>


    </a>
</div>

</body>
</html>

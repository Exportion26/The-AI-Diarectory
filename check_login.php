<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "ai";

$con = new mysqli($servername, $username, $password, $dbname);

if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}

$user = $_POST['Username'] ?? '';
$pass = $_POST['Password'] ?? '';

$user = mysqli_real_escape_string($con, $user);
$pass = mysqli_real_escape_string($con, $pass);

$sql = "SELECT * FROM member 
        WHERE Username = '$user' AND Password = '$pass' 
        LIMIT 1";

$result = mysqli_query($con, $sql);

if ($row = mysqli_fetch_assoc($result)) {

    $_SESSION['Username'] = $row['Username'];

    header("Location: index.php");   
    exit();
} else {
    echo "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
}

mysqli_close($con);
?>

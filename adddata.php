<?php
session_start();  

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "ai";

$con = new mysqli($servername, $username, $password, $dbname);

if ($con->connect_error) {
    die("Connection failed : " . $con->connect_error);
}

$user    = $_POST['Username'];
$name    = $_POST['Name'];
$surname = $_POST['Surname'];
$email   = $_POST['Email'];
$date    = $_POST['Date'];
$pass    = $_POST['Password'];

$sql = "INSERT INTO member (Username, Name, Surname, Email, Date, Password)
        VALUES ('$user', '$name', '$surname', '$email', '$date', '$pass')";

$query = mysqli_query($con, $sql);

if ($query) {
    $_SESSION['Username'] = $user;

    header("Location: index.php");
    exit();
} else {
    echo "เกิดข้อผิดพลาด : " . mysqli_error($con);
}

mysqli_close($con);
?>

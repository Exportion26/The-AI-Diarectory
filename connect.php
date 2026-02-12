<?php
$servername = "localhost";
$username = "root";
$password = "";
$con = new mysqli($servername,$username,$password);
if($con->connect_error){
    die("การเชื่อมต่อล้มเหลว : " .$con->connect_error);
}
echo "เชื่อมต่อฐานข้อมูลสำเร็จ";
?>
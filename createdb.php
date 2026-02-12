<?php
$servername = "localhost";
$username = "root";
$password = "";
$con = new mysqli($servername,$username,$password);
$sql = "create database ai";
if(mysqli_query($con,$sql)){
    echo "สร้างฐานข้อมูลสำเร็จ";
}else{
    echo "ไม่สามารถสร้างฐานข้อมูลได้ : " .mysqli_error($con);
}
mysqli_close($con);
?>
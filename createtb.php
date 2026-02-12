<?php
$servername = "localhost";
$username = "root";
$password = "";
$db = "ai";
$con = new mysqli($servername,$username,$password,$db);
$sql = "create table member(
UserID int(4)unsigned auto_increment primary key, Username varchar(30) not null, Password varchar(40) not null, Name varchar(100) not null, Surname varchar(100) not null, Date varchar(30) not null, Email varchar(40) not null
)";
if(mysqli_query($con,$sql)){
    echo "สร้างตารางสำเร็จ";
}else{
    echo "ไม่สามารถสร้างตารางได้ : " .mysqli_error($con);
}
mysqli_close($con);

?>
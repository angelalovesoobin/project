<?php
$num=$_REQUEST['t'];
$connection=mysqli_connect('localhost','root','','myweb');
mysqli_set_charset($connection, "utf8");
if (mysqli_connect_errno()) {
    echo("<p>Невозможно подключиться к базе данных: <br />". mysqli_connect_error()."</p>");
    exit();
}
$query="SELECT adress FROM test WHERE num=".$num;
$result=mysqli_multi_query($connection,$query);
$info=mysqli_fetch_row($result);
print_r($info[0]);
mysqli_free_result($result);
mysqli_close($connection);
?>
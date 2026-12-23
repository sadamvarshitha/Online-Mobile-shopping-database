<?php
$conn = mysqli_connect("localhost", "root", "YOUR PASSWORD", "mobile_shop");

if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}
?>

<?php
$password = "nanachan07"; 
$hash = password_hash($password, PASSWORD_DEFAULT);
echo $hash;
?>

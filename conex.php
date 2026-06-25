<?php
$host     = "localhost";
$user     = "root";
$password = "";
$database = "cafezes";
$conex = mysqli_connect($host, $user, $password, $database);
if (!$conex) die("Erro de conexão: " . mysqli_connect_error());
mysqli_set_charset($conex, "utf8mb4");
?>

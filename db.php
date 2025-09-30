<?php
$host = "sql206.ezyro.com"; 
$user = "ezyro_40055928";
$pass = "f4cc49325895c";
$db   = "ezyro_40055928_arcticchat";

$conn = new mysqli($host,$user,$pass,$db);
if($conn->connect_error) die("DB Connection Failed: ".$conn->connect_error);
$conn->set_charset("utf8mb4");
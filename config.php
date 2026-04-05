<?php
$conn = new mysqli("localhost","root","","chemtag");

if($conn->connect_error){
    die("Database Connection Failed");
}

session_start();
?>
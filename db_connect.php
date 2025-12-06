<?php
    $servername = "localhost";
    $user = "root";
    $password = "";

    try{
        $conn = new PDO("mysql:host=$servername;dbname=4phone", $user, $password);
        $conn -> setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }catch(\Throwable $e){
        echo "Connection Failed".$e->getMessage();
    }
?>
<?php
if(empty($_SESSION['csrf'])){
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function verifyCSRF(){
    if($_POST['csrf'] !== $_SESSION['csrf']){
        die("Invalid CSRF Token");
    }
}
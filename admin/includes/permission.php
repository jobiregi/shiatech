<?php
function requireRole($role){
    if($_SESSION['admin_role'] !== $role){
        die("Access denied.");
    }
}
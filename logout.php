<?php
require_once 'config/database.php';

// Hủy session
session_destroy();

// Chuyển hướng về trang chủ
header('Location: index.php');
exit;
?>
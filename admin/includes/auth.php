<?php
require_once dirname(__DIR__) . '/../config.php';
require_once dirname(__DIR__) . '/../db.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Get admin information
$admin_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT username FROM users WHERE user_id = ?');
$stmt->execute([$admin_id]);
$admin = $stmt->fetch(); 
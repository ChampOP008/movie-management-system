<?php
require '../db.php';
require 'includes/auth.php';

header('Content-Type: application/json');

if (!isset($_GET['theater_id']) || empty($_GET['theater_id'])) {
    echo json_encode([]);
    exit;
}

$theater_id = $_GET['theater_id'];

try {
    $stmt = $pdo->prepare("SELECT screen_id, screen_name FROM screens WHERE theater_id = ? ORDER BY screen_name");
    $stmt->execute([$theater_id]);
    $screens = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($screens);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
} 
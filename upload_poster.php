<?php
require 'db.php';

function uploadMoviePoster($movie_id, $file) {
    global $pdo;
    
    // Check if file was uploaded successfully
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Validate file type
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    if (!in_array($file['type'], $allowed_types)) {
        return false;
    }
    
    // Create uploads directory if it doesn't exist
    $upload_dir = 'uploads/posters/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'movie_' . $movie_id . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // Update database with new poster URL
        $stmt = $pdo->prepare('UPDATE movies SET poster_url = ? WHERE movie_id = ?');
        return $stmt->execute([$filepath, $movie_id]);
    }
    
    return false;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['poster'])) {
    $movie_id = $_POST['movie_id'] ?? null;
    
    if ($movie_id && uploadMoviePoster($movie_id, $_FILES['poster'])) {
        echo json_encode(['success' => true, 'message' => 'Poster uploaded successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to upload poster']);
    }
    exit;
}
?> 
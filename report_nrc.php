<?php
require 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$fullName   = trim($_POST['fullName'] ?? '');
$nrcNumber  = trim($_POST['nrcNumber'] ?? '');
$status     = $_POST['status'] ?? '';
$description = trim($_POST['description'] ?? '');

if (!$fullName || !$nrcNumber || !$status) {
    echo json_encode(['success' => false, 'message' => 'Required fields missing.']);
    exit;
}

// Handle police report upload
$reportPath = '';
if (isset($_FILES['policeReport']) && $_FILES['policeReport']['error'] === UPLOAD_ERR_OK) {
    $reportPath = saveUpload($_FILES['policeReport'], 'uploads/police_reports/');
    if (!$reportPath) {
        echo json_encode(['success' => false, 'message' => 'File upload failed.']);
        exit;
    }
}

$stmt = $conn->prepare("INSERT INTO nrc_reports 
    (full_name, nrc_number, status, description, police_report_path)
    VALUES (?,?,?,?,?)");
$stmt->bind_param("sssss", $fullName, $nrcNumber, $status, $description, $reportPath);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Submission failed.']);
}

function saveUpload($file, $dir) {
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $allowed = ['image/jpeg', 'image/png', 'application/pdf'];
    if (!in_array($file['type'], $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false;
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('file_', true) . '.' . $ext;
    $dest     = $dir . $filename;
    return move_uploaded_file($file['tmp_name'], $dest) ? $dest : false;
}
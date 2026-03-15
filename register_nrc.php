<?php
require 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$fullName  = trim($_POST['fullName'] ?? '');
$dob       = $_POST['dob'] ?? '';
$gender    = $_POST['gender'] ?? '';
$email     = trim($_POST['email'] ?? '');
$phone     = trim($_POST['phone'] ?? '');
$village   = trim($_POST['village'] ?? '');
$district  = trim($_POST['district'] ?? '');
$province  = $_POST['province'] ?? '';
$cardType  = $_POST['cardType'] ?? 'NRC'; // 'NRC' or 'KRC'

// Validate required fields
if (!$fullName || !$dob || !$gender || !$email || !$phone || !$village || !$district || !$province) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

// Handle photo upload
$photoPath = '';
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $photoPath = saveUpload($_FILES['photo'], 'uploads/photos/');
    if (!$photoPath) {
        echo json_encode(['success' => false, 'message' => 'Photo upload failed.']);
        exit;
    }
}

$prefix   = ($cardType === 'KRC') ? 'KRC' : 'NRC';
$refNumber = $prefix . '-' . date('Y') . '-' . strtoupper(substr(uniqid(), -6));

$stmt = $conn->prepare("INSERT INTO nrc_applications 
    (ref_number, full_name, dob, gender, email, phone, village, district, province, card_type, photo_path)
    VALUES (?,?,?,?,?,?,?,?,?,?,?)");
$stmt->bind_param("sssssssssss",
    $refNumber, $fullName, $dob, $gender, $email, $phone,
    $village, $district, $province, $cardType, $photoPath
);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'refNumber' => $refNumber]);
} else {
    echo json_encode(['success' => false, 'message' => 'Submission failed. Try again.']);
}

// ---- shared upload helper (or move to a separate helpers.php) ----
function saveUpload($file, $dir) {
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $allowed = ['image/jpeg', 'image/png', 'application/pdf'];
    if (!in_array($file['type'], $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false; // 5 MB cap
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('file_', true) . '.' . $ext;
    $dest     = $dir . $filename;
    return move_uploaded_file($file['tmp_name'], $dest) ? $dest : false;
}
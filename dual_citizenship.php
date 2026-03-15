<?php
require 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$fullName    = trim($_POST['fullName'] ?? '');
$dob         = $_POST['dob'] ?? '';
$nationality = trim($_POST['nationality'] ?? '');
$residence   = trim($_POST['residence'] ?? '');
$email       = trim($_POST['email'] ?? '');
$phone       = trim($_POST['phone'] ?? '');
$declaration = trim($_POST['declaration'] ?? '');

if (!$fullName || !$dob || !$nationality || !$residence || !$email || !$phone || !$declaration) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

// Handle optional document uploads
$nrcPath            = uploadIfPresent('nrc',            'uploads/dual/nrc/');
$zambianPassPath    = uploadIfPresent('zambianPassport','uploads/dual/zambian_passport/');
$foreignPassPath    = uploadIfPresent('foreignPassport','uploads/dual/foreign_passport/');
$birthCertPath      = uploadIfPresent('birthCert',      'uploads/dual/birth_cert/');

$refNumber = 'DUO-' . date('Y') . '-' . strtoupper(substr(uniqid(), -5));

$stmt = $conn->prepare("INSERT INTO dual_citizenship_applications
    (ref_number, full_name, dob, nationality, residence, email, phone, declaration,
     nrc_path, zambian_passport_path, foreign_passport_path, birth_cert_path)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
$stmt->bind_param("ssssssssssss",
    $refNumber, $fullName, $dob, $nationality, $residence,
    $email, $phone, $declaration,
    $nrcPath, $zambianPassPath, $foreignPassPath, $birthCertPath
);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'refNumber' => $refNumber]);
} else {
    echo json_encode(['success' => false, 'message' => 'Submission failed.']);
}

function uploadIfPresent($fieldName, $dir) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) return '';
    return saveUpload($_FILES[$fieldName], $dir);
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
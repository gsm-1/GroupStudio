<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $conn->prepare("SELECT id, name, password_hash FROM admins WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if ($result && password_verify($password, $result['password_hash'])) {
    $_SESSION['admin_id']   = $result['id'];
    $_SESSION['admin_name'] = $result['name'];
    echo json_encode(['success' => true, 'name' => $result['name']]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
}
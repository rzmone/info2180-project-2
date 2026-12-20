<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}
require 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$contactId = (int)($data['contact_id'] ?? 0);
$comment = trim($data['comment'] ?? '');

if ($comment === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Note cannot be empty']);
    exit();
}

$stmt = $pdo->prepare("INSERT INTO notes (contact_id, comment, created_by, created_at) VALUES (?, ?, ?, NOW())");
$stmt->execute([$contactId, $comment, $_SESSION['user_id']]);

$upd = $pdo->prepare("UPDATE contacts SET updated_at = NOW() WHERE id = ?");
$upd->execute([$contactId]);

header('Content-Type: application/json');
echo json_encode(['success' => true]);
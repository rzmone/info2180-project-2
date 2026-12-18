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
$currentType = $data['type'] ?? 'Sales Lead';

$newType = ($currentType === 'Sales Lead') ? 'Support' : 'Sales Lead';

$stmt = $pdo->prepare("UPDATE contacts SET type = ?, updated_at = NOW() WHERE id = ?");
$stmt->execute([$newType, $contactId]);

header('Content-Type: application/json');
echo json_encode(['success' => true, 'new_type' => $newType]);
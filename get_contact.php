<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}
require 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT c.*,
           cb.firstname AS created_by_fname, cb.lastname AS created_by_lname,
           au.firstname AS assigned_fname, au.lastname AS assigned_lname
    FROM contacts c
    LEFT JOIN users cb ON c.created_by = cb.id
    LEFT JOIN users au ON c.assigned_to = au.id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$contact = $stmt->fetch();

$nstmt = $pdo->prepare("
    SELECT n.comment, n.created_at, u.firstname, u.lastname
    FROM notes n
    JOIN users u ON n.created_by = u.id
    WHERE n.contact_id = ?
    ORDER BY n.created_at DESC
");
$nstmt->execute([$id]);
$notes = $nstmt->fetchAll();

header('Content-Type: application/json');
echo json_encode(['contact' => $contact, 'notes' => $notes]);
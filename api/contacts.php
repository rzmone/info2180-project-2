<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Please log in to view contacts.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

require_once __DIR__ . '/db.php';

$filter = $_GET['filter'] ?? 'all';
$where = '';
$params = [];

switch ($filter) {
    case 'sales':
        $where = 'WHERE LOWER(c.type) IN (\'sales lead\', \'sales\')';
        break;
    case 'support':
        $where = 'WHERE LOWER(c.type) = \'support\'';
        break;
    case 'mine':
        $where = 'WHERE c.assigned_to = :user_id';
        $params[':user_id'] = $_SESSION['user_id'];
        break;
    case 'all':
        break;
    default:
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Unknown contact filter.']);
        exit;
}

try {
    $stmt = $pdo->prepare(
        'SELECT c.id, c.title, c.firstname, c.lastname, c.email, c.company, c.type,
                c.assigned_to, assigned.firstname AS assigned_firstname,
                assigned.lastname AS assigned_lastname
         FROM contacts c
         LEFT JOIN users assigned ON assigned.id = c.assigned_to
         ' . $where . '
         ORDER BY c.created_at DESC, c.id DESC'
    );
    $stmt->execute($params);

    echo json_encode(['status' => 'success', 'contacts' => $stmt->fetchAll()]);
} catch (PDOException $error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Unable to load contacts right now.']);
}

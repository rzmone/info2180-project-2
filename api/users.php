<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized: Admin access required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->query('SELECT id, firstname, lastname, email, role, created_at FROM users ORDER BY created_at DESC');
    $users = $stmt->fetchAll();

    foreach ($users as &$u) {
        $u['firstname'] = htmlspecialchars($u['firstname'], ENT_QUOTES, 'UTF-8');
        $u['lastname'] = htmlspecialchars($u['lastname'], ENT_QUOTES, 'UTF-8');
        $u['email'] = htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8');
        $u['role'] = htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8');
    }

    echo json_encode(['status' => 'success', 'users' => $users]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'Member';

    if (empty($firstname) || empty($lastname) || !$email || !in_array($role, ['Admin', 'Member'], true)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Please complete all fields with valid data.']);
        exit;
    }

    if (!preg_match('/^(?=.*[a-zA-Z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Password must be at least 8 characters with at least one letter, one capital letter, and one number.'
        ]);
        exit;
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => 'A user with that email already exists.']);
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO users (firstname, lastname, password, email, role, created_at)
         VALUES (:firstname, :lastname, :password, :email, :role, NOW())'
    );
    $stmt->execute([
        ':firstname' => $firstname,
        ':lastname' => $lastname,
        ':password' => $hashedPassword,
        ':email' => $email,
        ':role' => $role
    ]);

    echo json_encode(['status' => 'success', 'message' => 'New user created successfully.']);
    exit;
}
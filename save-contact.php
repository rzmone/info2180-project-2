<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'errors' => ['You must be logged in.']]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

try {
    $title      = trim($_POST['title'] ?? '');
    $firstname  = trim(strip_tags($_POST['firstname'] ?? ''));
    $lastname   = trim(strip_tags($_POST['lastname'] ?? ''));
    $email      = trim($_POST['email'] ?? '');
    $telephone  = is_string($_POST['telephone'] ?? null) ? trim($_POST['telephone']) : '';
    $company    = trim(strip_tags($_POST['company'] ?? ''));
    $type       = trim($_POST['type'] ?? '');
    $assignedTo = filter_var($_POST['assigned_to'] ?? '', FILTER_VALIDATE_INT);

    $errors = [];
    if (!in_array($title, ['Mr', 'Mrs', 'Ms', 'Dr', 'Prof'], true)) $errors[] = 'Please choose a valid title.';
    if ($firstname === '' || !preg_match("/^[\p{L} '\-]{1,50}$/u", $firstname)) $errors[] = 'Enter a valid first name.';
    if ($lastname === ''  || !preg_match("/^[\p{L} '\-]{1,50}$/u", $lastname))  $errors[] = 'Enter a valid last name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($telephone === '') {
        $errors[] = 'Telephone is required.';
    } elseif (!preg_match('/^\+?[0-9() -]+$/D', $telephone)
        || strlen($telephone) > 20 || strlen(preg_replace('/\D/', '', $telephone)) < 7) {
        $errors[] = 'Enter at least 7 digits. Use only numbers, spaces, parentheses, hyphens and an optional leading +.';
    }
    if ($company === '') $errors[] = 'Company is required.';
    if (!in_array($type, ['Sales Lead', 'Support'], true)) $errors[] = 'Choose Sales Lead or Support.';

    if ($assignedTo === false) {
        $errors[] = 'Choose a user to assign this contact to.';
    } else {
        $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ?");
        $check->execute([$assignedTo]);
        if (!$check->fetchColumn()) $errors[] = 'Assigned user does not exist.';
    }

    if ($errors) {
        echo json_encode(['success' => false, 'errors' => $errors]);
        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO contacts
           (title, firstname, lastname, email, telephone, company, type,
            assigned_to, created_by, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
    );
    $stmt->execute([$title, $firstname, $lastname, $email, $telephone,
                    $company, $type, $assignedTo, $_SESSION['user_id']]);

    echo json_encode(['success' => true, 'message' => 'Contact added successfully!']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'errors' => ['Database error. Please try again.']]);
}

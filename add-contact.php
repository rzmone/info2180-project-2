<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Not logged in');
}

$users = $pdo->query("SELECT id, firstname, lastname FROM users ORDER BY firstname")
             ->fetchAll(PDO::FETCH_ASSOC);
?>
<h1>New Contact</h1>
<div id="contact-message"></div>

<form id="contact-form">
  <label>Title
    <select name="title">
      <option>Mr</option><option>Mrs</option><option>Ms</option>
      <option>Dr</option><option>Prof</option>
    </select>
  </label>

  <label>First Name <input type="text" name="firstname" placeholder="Jane" required></label>
  <label>Last Name <input type="text" name="lastname" placeholder="Doe" required></label>
  <label>Email <input type="email" name="email" placeholder="something@example.com" required></label>
  <label>Telephone (required) <input type="tel" name="telephone" autocomplete="tel" maxlength="20" required></label>
  <label>Company <input type="text" name="company"></label>

  <label>Type
    <select name="type">
      <option value="Sales Lead">Sales Lead</option>
      <option value="Support">Support</option>
    </select>
  </label>

  <label>Assigned To
    <select name="assigned_to" required>
      <?php foreach ($users as $u): ?>
        <option value="<?= (int)$u['id'] ?>">
          <?= htmlspecialchars($u['firstname'] . ' ' . $u['lastname']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <button type="submit">Save</button>
</form>

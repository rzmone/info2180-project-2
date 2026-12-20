<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}
$contactId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$currentUserId = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Contact Details</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6fb; margin: 0; padding: 20px; color: #222; }
        .container { max-width: 1000px; margin: 0 auto; }
        .card { background: #fff; border-radius: 8px; padding: 20px; margin-bottom: 20px; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .top-row { display: flex; align-items: center; gap: 20px; }
        .avatar { width: 50px; height: 50px; border-radius: 50%; background: #dfe3ec; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        h1 { margin: 0; font-size: 24px; }
        .meta { color: #666; font-size: 13px; margin-top: 4px; }
        .actions { margin-left: auto; display: flex; gap: 10px; }
        .btn { border: none; padding: 10px 16px; border-radius: 5px; cursor: pointer; font-size: 13px; font-weight: bold; }
        .btn-green { background: #3ccf7e; color: #fff; }
        .btn-orange { background: #f5a623; color: #222; }
        .btn-purple { background: #5b5be6; color: #fff; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px 60px; }
        .info-item label { display: block; color: #666; font-size: 12px; margin-bottom: 4px; }
        .info-item span { font-size: 15px; }
        .note { border-top: 1px solid #eee; padding: 14px 0; }
        .note strong { display: block; margin-bottom: 4px; }
        .note small { color: #666; }
        textarea { width: 100%; min-height: 80px; padding: 10px; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; font-family: inherit; }
        .note-actions { text-align: right; margin-top: 10px; }
        .error { color: #c00; margin-top: 8px; }
    </style>
</head>
<body>
<div class="container">

    <div class="card">
        <div class="top-row">
            <div class="avatar">👤</div>
            <div>
                <h1 id="contact-name">Loading...</h1>
                <div class="meta" id="contact-meta"></div>
            </div>
            <div class="actions">
                <button class="btn btn-green" id="assign-me">Assign to me</button>
                <button class="btn btn-orange" id="toggle-type">Switch Type</button>
            </div>
        </div>
    </div>

    <div class="card info-grid">
        <div class="info-item"><label>Email</label><span id="c-email"></span></div>
        <div class="info-item"><label>Telephone</label><span id="c-phone"></span></div>
        <div class="info-item"><label>Company</label><span id="c-company"></span></div>
        <div class="info-item"><label>Assigned To</label><span id="c-assigned"></span></div>
    </div>

    <div class="card">
        <h2 style="margin-top:0;">Notes</h2>
        <div id="notes-list"></div>
        <div>
            <textarea id="note-input" placeholder="Enter details here"></textarea>
            <div class="note-actions">
                <button class="btn btn-purple" id="add-note">Add Note</button>
            </div>
            <div class="error" id="note-error"></div>
        </div>
    </div>

</div>

<script>
const contactId = <?= $contactId ?>;
const currentUserId = <?= $currentUserId ?>;

function escapeHtml(str) {
    const d = document.createElement('div');
    d.textContent = str ?? '';
    return d.innerHTML;
}

function formatDate(dt) {
    const d = new Date(dt.replace(' ', 'T'));
    return d.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
}

function loadContact() {
    fetch(`get_contact.php?id=${contactId}`)
        .then(r => r.json())
        .then(data => {
            const c = data.contact;
            if (!c) { document.getElementById('contact-name').textContent = 'Contact not found'; return; }

            document.getElementById('contact-name').textContent =
                `${c.title ? c.title + ' ' : ''}${c.firstname} ${c.lastname}`;

            document.getElementById('contact-meta').innerHTML =
                `Created on ${formatDate(c.created_at)} by ${escapeHtml(c.created_by_fname)} ${escapeHtml(c.created_by_lname)}<br>` +
                `Updated on ${formatDate(c.updated_at)}`;

            document.getElementById('c-email').textContent = c.email;
            document.getElementById('c-phone').textContent = c.telephone || '—';
            document.getElementById('c-company').textContent = c.company || '—';
            document.getElementById('c-assigned').textContent =
                c.assigned_fname ? `${c.assigned_fname} ${c.assigned_lname}` : 'Unassigned';

            const tBtn = document.getElementById('toggle-type');
            tBtn.textContent = c.type === 'Sales Lead' ? 'Switch to Support' : 'Switch to Sales Lead';
            tBtn.dataset.currentType = c.type;

            renderNotes(data.notes);
        });
}

function renderNotes(notes) {
    const list = document.getElementById('notes-list');
    list.innerHTML = '';
    if (!notes.length) {
        list.innerHTML = '<p style="color:#888;">No notes yet.</p>';
        return;
    }
    notes.forEach(n => {
        const div = document.createElement('div');
        div.className = 'note';
        div.innerHTML =
            `<strong>${escapeHtml(n.firstname)} ${escapeHtml(n.lastname)}</strong>` +
            `<p>${escapeHtml(n.comment)}</p>` +
            `<small>${escapeHtml(n.created_at)}</small>`;
        list.appendChild(div);
    });
}

document.getElementById('assign-me').addEventListener('click', () => {
    fetch('assign_contact.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ contact_id: contactId })
    }).then(r => r.json()).then(() => loadContact());
});

document.getElementById('toggle-type').addEventListener('click', () => {
    const currentType = document.getElementById('toggle-type').dataset.currentType;
    fetch('toggle_type.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ contact_id: contactId, type: currentType })
    }).then(r => r.json()).then(() => loadContact());
});

document.getElementById('add-note').addEventListener('click', () => {
    const input = document.getElementById('note-input');
    const errBox = document.getElementById('note-error');
    errBox.textContent = '';
    const comment = input.value.trim();

    if (!comment) {
        errBox.textContent = 'Please enter a note.';
        return;
    }

    fetch('add_note.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ contact_id: contactId, comment })
    })
    .then(r => r.json())
    .then(res => {
        if (res.error) { errBox.textContent = res.error; return; }
        input.value = '';
        loadContact();
    });
});

loadContact();
</script>
</body>
</html>
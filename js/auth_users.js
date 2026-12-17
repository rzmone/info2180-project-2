document.addEventListener('DOMContentLoaded', () => {
    const feedback = document.getElementById('feedback-msg');

    const showFeedback = (message, isError = false) => {
        if (!feedback) return;
        feedback.textContent = message;
        feedback.style.color = isError ? 'red' : 'green';
    };

    // 1. LOGIN FORM HANDLER
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(loginForm);

            try {
                const res = await fetch('api/login.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.status === 'success') {
                    // Swap destination easily once dashboard.html is ready
                    window.location.href = 'users.html';
                } else {
                    showFeedback(data.message, true);
                }
            } catch (err) {
                showFeedback('Network error while logging in.', true);
            }
        });
    }

    // 2. LOAD USERS TABLE (on users.html)
    const usersTableBody = document.getElementById('users-table-body');
    if (usersTableBody) {
        fetch('api/users.php')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    usersTableBody.innerHTML = data.users.map(user => `
                        <tr>
                            <td>${user.firstname} ${user.lastname}</td>
                            <td>${user.email}</td>
                            <td>${user.role}</td>
                            <td>${user.created_at}</td>
                        </tr>
                    `).join('');
                } else {
                    showFeedback(data.message, true);
                }
            })
            .catch(() => showFeedback('Failed to load users.', true));
    }

    // 3. CREATE NEW USER FORM (on new-user.html)
    const newUserForm = document.getElementById('new-user-form');
    if (newUserForm) {
        newUserForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const password = document.getElementById('password').value;
            const regex = /^(?=.*[a-zA-Z])(?=.*[A-Z])(?=.*\d).{8,}$/;

            if (!regex.test(password)) {
                showFeedback('Password must be at least 8 characters with 1 letter, 1 uppercase letter, and 1 number.', true);
                return;
            }

            const formData = new FormData(newUserForm);

            try {
                const res = await fetch('api/users.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.status === 'success') {
                    showFeedback(data.message, false);
                    newUserForm.reset();
                } else {
                    showFeedback(data.message, true);
                }
            } catch (err) {
                showFeedback('Network error while creating user.', true);
            }
        });
    }

    // 4. LOGOUT BUTTON HANDLER
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', async () => {
            try {
                const res = await fetch('api/logout.php', { method: 'POST' });
                const data = await res.json();
                if (data.status === 'success') {
                    window.location.href = 'login.html';
                }
            } catch (err) {
                showFeedback('Logout failed.', true);
            }
        });
    }
});
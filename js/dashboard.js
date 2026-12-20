function initWorkspace(session) {
    const body = document.getElementById('contacts-table-body');
    const count = document.getElementById('contact-count');
    const summary = document.getElementById('table-summary');
    const feedback = document.getElementById('feedback-msg');
    const filterButtons = [...document.querySelectorAll('[data-filter]')];
    const filterTitles = {
        all: 'All contacts',
        sales: 'Sales leads',
        support: 'Support contacts',
        mine: 'Assigned to me'
    };
    let currentFilter = 'all';

    const setMessage = (message, isError = false) => {
        feedback.textContent = message;
        feedback.classList.toggle('error', isError);
    };

    const makeCell = (text, className = '') => {
        const cell = document.createElement('td');
        if (className) cell.className = className;
        cell.textContent = text || '—';
        return cell;
    };

    const renderContacts = contacts => {
        body.replaceChildren();
        count.textContent = `${contacts.length} ${contacts.length === 1 ? 'contact' : 'contacts'}`;
        summary.textContent = contacts.length ? `Showing ${contacts.length} ${contacts.length === 1 ? 'contact' : 'contacts'}` : 'No contacts to show';

        if (!contacts.length) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 5;
            cell.className = 'table-message empty-state';
            cell.textContent = currentFilter === 'all'
                ? 'No contacts yet. Add your first contact to get started.'
                : 'No contacts match this filter.';
            row.append(cell);
            body.append(row);
            return;
        }

        contacts.forEach(contact => {
            const row = document.createElement('tr');
            const nameCell = document.createElement('td');
            const name = document.createElement('a');
            name.className = 'contact-name';
            name.textContent = [contact.title, contact.firstname, contact.lastname].filter(Boolean).join(' ');
            nameCell.append(name);
            row.append(nameCell, makeCell(contact.email), makeCell(contact.company));

            const typeCell = document.createElement('td');
            const badge = document.createElement('span');
            const isSales = /^(sales lead|sales)$/i.test(contact.type || '');
            badge.className = `type-badge ${isSales ? 'sales' : 'support'}`;
            badge.textContent = contact.type || 'Other';
            typeCell.append(badge);
            row.append(typeCell);

            const actionCell = document.createElement('td');
            actionCell.className = 'action-cell';
            const viewLink = document.createElement('a');
            viewLink.className = 'view-link';
            viewLink.href = `contact_details.php?id=${encodeURIComponent(contact.id)}`;
            name.href = viewLink.href;
            viewLink.textContent = 'View';
            viewLink.setAttribute('aria-label', `View ${[contact.firstname, contact.lastname].filter(Boolean).join(' ')}`);
            actionCell.append(viewLink);
            row.append(actionCell);
            body.append(row);
        });
    };

    let latest = 0;
    const loadContacts = async () => {
        const ticket = ++latest;
        setMessage('');
        count.textContent = 'Loading contacts…';
        body.innerHTML = '<tr><td colspan="5" class="table-message">Loading contacts…</td></tr>';
        try {
            const response = await fetch(`api/contacts.php?filter=${encodeURIComponent(currentFilter)}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            });
            if (response.status === 401) {
                navigate('login.html', 'replace');
                return;
            }
            const data = await response.json().catch(() => ({}));
            if (ticket !== latest || !body.isConnected) return;
            if (!response.ok || data.status !== 'success') throw new Error(data.message || 'Unable to load contacts. Please check the database connection and try again.');
            document.getElementById('contacts-heading').textContent = filterTitles[currentFilter];
            renderContacts(data.contacts);
        } catch (error) {
            if (ticket !== latest || !body.isConnected) return;
            body.replaceChildren();
            count.textContent = 'Contacts unavailable';
            summary.textContent = 'Unable to load contacts';
            setMessage(error.message || 'Unable to load contacts. Please try again.', true);
        }
    };

    const dialog = document.getElementById('contact-dialog');
    const content = document.getElementById('content');
    let request;

    dialog.addEventListener('close', () => {
        request.abort();
        content.replaceChildren();
        if (body) loadContacts();
    });

    // Delegate clicks because filtering replaces the contact rows.
    document.body.addEventListener('click', async event => {
        const link = event.target.closest('a[href="add-contact.php"], a.view-link, a.contact-name');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        request = new AbortController();
        const { signal } = request;
        content.textContent = 'Loading…';
        dialog.showModal();
        try {
            const response = await fetch(link.href, { signal, cache: 'no-store' });
            if (response.status === 401 || response.redirected) {
                navigate('login.html', 'replace');
                return;
            }
            if (!response.ok) throw new Error();
            const html = await response.text();
            if (signal.aborted) return;
            if (link.getAttribute('href') === 'add-contact.php') {
                content.innerHTML = html;
            } else {
                // Keep the standalone details page's styles and scripts scoped to its document.
                const frame = document.createElement('iframe');
                frame.title = 'Contact details';
                frame.srcdoc = html;
                content.replaceChildren(frame);
            }
        } catch {
            if (!signal.aborted) content.textContent = 'Unable to load this page. Go back and try again.';
        }
    });

    filterButtons.forEach(button => button.addEventListener('click', () => {
        currentFilter = button.dataset.filter;
        filterButtons.forEach(item => {
            const active = item === button;
            item.classList.toggle('selected', active);
            item.setAttribute('aria-pressed', String(active));
        });
        loadContacts();
    }));

    const name = session.fullname || 'Account';
    document.getElementById('user-name').textContent = name;
    document.getElementById('user-avatar').textContent = name.trim().charAt(0).toUpperCase() || 'D';
    if (body) loadContacts();

    document.getElementById('logout-btn').addEventListener('click', async () => {
        try {
            const response = await fetch('api/logout.php', { method: 'POST', credentials: 'same-origin' });
            if (!response.ok) throw new Error('Unable to log out. Please try again.');
            navigate('login.html', 'replace');
        } catch (error) {
            setMessage(error.message, true);
        }
    });
}

const routes = ['login.html', 'dashboard.html', 'users.html', 'new-user.html'];
let pending;

async function readPage(route, signal) {
    const response = await fetch(route, { signal });
    if (!response.ok) throw new Error('Page unavailable');
    return new DOMParser().parseFromString(await response.text(), 'text/html');
}

async function navigate(route, mode = 'push') {
    pending?.abort();
    pending = new AbortController();
    const { signal } = pending;
    try {
        let session;
        if (route !== 'login.html') {
            const response = await fetch('api/session_status.php', { signal, cache: 'no-store' });
            if (response.status === 401) return navigate('login.html', 'replace');
            if (!response.ok) throw new Error('Session unavailable');
            session = await response.json();
            if (!session.logged_in) return navigate('login.html', 'replace');
            if (session.role !== 'Admin' && route !== 'dashboard.html') {
                return navigate('dashboard.html', 'replace');
            }
        }

        // Reuse the dashboard shell so every workspace has the same contact dialog.
        const adminPage = route === 'users.html' || route === 'new-user.html';
        const [page, shell] = await Promise.all([
            mode === 'initial' ? document : readPage(route, signal),
            adminPage ? readPage('dashboard.html', signal) : null
        ]);
        if (signal.aborted) return;
        const body = (shell || page).body;
        if (adminPage) {
            body.classList.add('admin');
            body.querySelector('main').replaceWith(page.querySelector('main'));
            body.querySelector('#contact-dialog button').textContent =
                route === 'users.html' ? '← Back to users' : '← Back to new user';
            for (const link of body.querySelectorAll('.nav-link')) {
                const active = link.getAttribute('href') === 'users.html';
                link.classList.toggle('active', active);
                if (active) link.setAttribute('aria-current', 'page');
                else link.removeAttribute('aria-current');
            }
        }
        if (session && session.role !== 'Admin') body.querySelector('a[href="users.html"]').remove();
        if (mode === 'replace') history.replaceState(null, '', route);
        else if (mode === 'push' && !location.pathname.endsWith('/' + route)) history.pushState(null, '', route);
        document.title = page.title;
        if (body !== document.body) document.body.replaceWith(body);
        if (session) initWorkspace(session);
        initAccounts();
        window.scrollTo(0, 0);
    } catch (error) {
        if (signal.aborted) return;
        document.body.hidden = false;
        const message = document.getElementById('feedback-msg');
        message.classList.add('error');
        message.textContent = 'Could not load the page. Please try again.';
    }
}

document.addEventListener('click', event => {
    const route = event.target.closest('a')?.getAttribute('href');
    if (!routes.includes(route) || event.defaultPrevented || event.button !== 0 ||
        event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    navigate(route);
});

const currentPage = () => location.pathname.split('/').pop();
window.addEventListener('popstate', () => navigate(currentPage(), 'history'));
if (currentPage() === 'login.html') initAccounts();
else navigate(currentPage(), 'initial');

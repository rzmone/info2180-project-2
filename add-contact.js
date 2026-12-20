document.addEventListener('submit', async (e) => {
  if (e.target.id !== 'contact-form') return;
  e.preventDefault();

  const box = document.getElementById('contact-message');
  box.innerHTML = '';

  try {
    const res  = await fetch('save-contact.php', { method: 'POST', body: new FormData(e.target) });
    if (res.status === 401) return navigate('login.html', 'replace');
    const data = await res.json();

    if (data.success) {
      box.className = 'success';
      box.textContent = data.message;
      e.target.reset();
    } else {
      box.className = 'error';
      const ul = document.createElement('ul');
      data.errors.forEach(msg => {
        const li = document.createElement('li');
        li.textContent = msg;
        ul.appendChild(li);
      });
      box.appendChild(ul);
    }
  } catch (err) {
    box.className = 'error';
    box.textContent = 'Something went wrong. Please try again.';
  }
});

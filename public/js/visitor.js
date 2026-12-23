(() => {
    const button = document.getElementById('visitor-login');
    if (button) {
        button.addEventListener('click', async () => {
            button.disabled = true;
            const message = document.getElementById('visitor-message');
            message.textContent = 'Menyiapkan sesi…';
            try {
                const response = await fetch('/api/visitor/login', {
                    method: 'POST', credentials: 'same-origin', redirect: 'error',
                    headers: {'Content-Type': 'application/json', 'Accept':'application/json', 'X-SiagaNow-Mode':'browser'},
                    body: '{}',
                });
                if (!response.ok || !(await response.json()).data?.id) throw new Error();
                location.replace('/');
            } catch {
                button.disabled = false;
                message.textContent = 'Sesi belum tersedia. Periksa koneksi dan coba lagi.';
            }
        });
        return;
    }
    document.querySelectorAll('[data-family-action]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const submit = form.querySelector('button');
            submit.disabled = true;
            try {
                const response = await fetch(form.action, {method:'POST',body:new FormData(form),
                    headers:{Accept:'application/json'},redirect:'error'});
                const result = await response.json();
                if (!response.ok) {
                    form.querySelector('output').textContent = Object.values(result.errors || {}).flat().join(' ') || 'Periksa isian Anda.';
                    return;
                }
                location.reload();
            } catch { form.querySelector('output').textContent = 'Belum tersimpan. Coba lagi.'; }
            finally {submit.disabled = false;}
        });
    });
})();

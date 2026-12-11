document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('.sidebar');
    if (!sidebar || document.querySelector('.mobile-nav-bar')) return;

    const bar = document.createElement('div');
    bar.className = 'mobile-nav-bar';
    bar.innerHTML = `
        <span class="mobile-nav-brand">KEVINSOFT</span>
        <button type="button" class="mobile-nav-toggle" aria-expanded="false">☰ Menú</button>
    `;
    sidebar.parentNode.insertBefore(bar, sidebar);

    const btn = bar.querySelector('.mobile-nav-toggle');
    btn.addEventListener('click', () => {
        const abierto = sidebar.classList.toggle('mobile-open');
        btn.setAttribute('aria-expanded', String(abierto));
        btn.textContent = abierto ? '✕ Cerrar' : '☰ Menú';
    });
});

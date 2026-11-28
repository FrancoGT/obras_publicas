// Comportamiento del layout E (equivalente a template.js de ALUI, sin el código de demo).

// Si una petición AJAX responde 401 (sesión expirada), volver al login.
if (window.jQuery) {
    jQuery(document).ajaxError(function (event, xhr) {
        if (xhr.status === 401) {
            const destino = (xhr.responseJSON && xhr.responseJSON.redirect) || document.body.dataset.loginUrl;
            if (destino) window.location.href = destino;
        }
    });
}

(function () {
    const sidebar = document.getElementById('admin-sidebar');
    if (!sidebar) return;

    const toggles = document.querySelectorAll('.menu-toggle');

    function setMenuOpen(open) {
        sidebar.classList.toggle('open', open);
        toggles.forEach((t) => t.setAttribute('aria-expanded', String(open)));
    }

    toggles.forEach((t) => t.addEventListener('click', (e) => {
        e.preventDefault();
        setMenuOpen(!sidebar.classList.contains('open'));
    }));

    document.querySelectorAll('.sidebar-mini-btn').forEach((b) => b.addEventListener('click', () => {
        sidebar.classList.toggle('sidebar-mini');
    }));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('open')) {
            setMenuOpen(false);
            if (toggles[0]) toggles[0].focus();
        }
    });
})();

'use strict';
/* Comportamiento de la interfaz: iconos, tema, barra lateral y menú de usuario. */
(function () {
  if (window.lucide) lucide.createIcons();

  const body = document.body;
  const guardar = (clave, valor) => { try { localStorage.setItem(clave, valor); } catch (e) { /* sin almacenamiento */ } };
  const leer = (clave) => { try { return localStorage.getItem(clave); } catch (e) { return null; } };

  /* Tema claro / oscuro (el valor inicial se aplica en template/styles.php) */
  document.getElementById('themeBtn')?.addEventListener('click', () => {
    const tema = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = tema;
    guardar('obras-tema', tema);
  });

  /* Buscador de tablas: <input data-filtrar="idTabla"> */
  document.querySelectorAll('[data-filtrar]').forEach((campo) => campo.addEventListener('input', () => {
    const texto = campo.value.trim().toLowerCase();
    document.querySelectorAll(`#${campo.dataset.filtrar} tbody tr`).forEach((fila) => {
      fila.hidden = !fila.textContent.toLowerCase().includes(texto);
    });
  }));

  /* Barra lateral */
  const contraerBtn = document.getElementById('collapseBtn');
  const menuBtn = document.getElementById('menuBtn');
  if (!contraerBtn || !menuBtn) return;

  const contraer = (si) => {
    body.classList.toggle('sidebar-collapsed', si);
    contraerBtn.querySelector('.collapse-text').textContent = si ? 'Expandir menú' : 'Contraer menú';
  };
  const abrirMenu = (si) => {
    body.classList.toggle('sidebar-open', si);
    menuBtn.setAttribute('aria-expanded', String(si));
  };

  contraer(leer('obras-menu') === '1');
  contraerBtn.addEventListener('click', () => {
    if (window.innerWidth <= 1024) { abrirMenu(false); return; }
    const si = !body.classList.contains('sidebar-collapsed');
    contraer(si);
    guardar('obras-menu', si ? '1' : '0');
  });
  menuBtn.addEventListener('click', () => abrirMenu(!body.classList.contains('sidebar-open')));
  document.getElementById('backdrop').addEventListener('click', () => abrirMenu(false));

  /* Menú de usuario */
  const perfilBtn = document.getElementById('profileBtn');
  const perfil = document.getElementById('profileDropdown');
  const abrirPerfil = (si) => {
    perfil.classList.toggle('open', si);
    perfilBtn.setAttribute('aria-expanded', String(si));
  };
  perfilBtn.addEventListener('click', () => abrirPerfil(!perfil.classList.contains('open')));
  document.addEventListener('click', (e) => { if (!e.target.closest('.has-dropdown')) abrirPerfil(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { abrirPerfil(false); abrirMenu(false); }
  });
})();

'use strict';
/*
 * Formularios en modales.
 *   <button data-modal="idDialog">                      abre el formulario vacío
 *   <button data-modal="idDialog" data-registro="{…}">  lo abre con los datos del registro
 * data-registro: { registro: identificador cifrado, campo: valor, "grupo[]": [valores], fijos: [nombres o valores bloqueados] }
 */
(function () {
  const mostrarErrores = (form, errores) => {
    form.querySelectorAll('[data-error]').forEach((caja) => {
      const mensaje = errores[caja.dataset.error];
      caja.textContent = mensaje || '';
      caja.hidden = !mensaje;
    });
    const primera = form.querySelector('[data-error]:not([hidden])');
    if (primera) primera.scrollIntoView({ block: 'center' });
  };

  const abrir = (dialogo, datos) => {
    const form = dialogo.querySelector('form');
    const modo = datos ? 'editar' : 'nuevo';
    const fijos = datos?.fijos || [];

    form.reset();
    mostrarErrores(form, {});
    form.elements.registro.value = datos?.registro || '';

    for (const campo of form.elements) {
      if (!campo.name || campo.type === 'hidden') continue;
      if (campo.type === 'checkbox') {
        if (datos) {
          const valor = datos[campo.name];
          campo.checked = Array.isArray(valor) ? valor.includes(campo.value) : Boolean(valor);
        }
        campo.disabled = fijos.includes(campo.name) || fijos.includes(campo.value);
      } else {
        campo.value = datos?.[campo.name] ?? '';
        if (campo.dataset.requerido) campo.required = campo.dataset.requerido === modo;
      }
    }

    // Una opción inactiva solo se muestra si el registro ya la tiene
    form.querySelectorAll('[data-inactivo]').forEach((op) => { op.hidden = !op.querySelector('input').checked; });
    dialogo.querySelectorAll('[data-solo]').forEach((el) => { el.hidden = el.dataset.solo !== modo; });
    dialogo.showModal();
    dialogo.scrollTop = 0;
    form.querySelector('.field input').focus();
  };

  const enviar = async (form) => {
    const boton = form.querySelector('[type=submit]');
    boton.disabled = true;
    try {
      const r = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
      });
      const json = await r.json().catch(() => ({}));

      if (r.ok && json.ok) { location.reload(); return; }
      if (r.status === 401 && json.redirect) { location.href = json.redirect; return; }
      mostrarErrores(form, json.errores || {
        general: r.status === 403 ? 'No se pudo guardar: recargue la página y vuelva a intentarlo.' : 'Ocurrió un error al guardar.',
      });
    } catch (e) {
      mostrarErrores(form, { general: 'No hay conexión con el servidor.' });
    }
    boton.disabled = false;
  };

  document.querySelectorAll('[data-modal]').forEach((boton) => boton.addEventListener('click', () => {
    abrir(document.getElementById(boton.dataset.modal), boton.dataset.registro ? JSON.parse(boton.dataset.registro) : null);
  }));
  document.querySelectorAll('dialog.modal').forEach((dialogo) => {
    dialogo.querySelectorAll('[data-cerrar]').forEach((b) => b.addEventListener('click', () => dialogo.close()));
    dialogo.querySelector('form').addEventListener('submit', (e) => { e.preventDefault(); enviar(e.target); });
  });
})();
